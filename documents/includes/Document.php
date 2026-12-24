<?php
/**
 * Document model: builds an Invoice or Quotation from form input, validates it
 * and calculates every amount server-side (client-side totals are never trusted).
 *
 * The object only lives for the duration of one request – nothing is persisted.
 */
final class Document
{
    public const TYPE_INVOICE   = 'invoice';
    public const TYPE_QUOTATION = 'quotation';

    public const TAX_CGST_SGST = 'cgst_sgst';
    public const TAX_IGST      = 'igst';

    public const MAX_ITEMS = 100;
    public const MAX_TERMS = 15;
    // Keep even the intermediate tax calculation within JavaScript's safe integers.
    public const MAX_LINE_PAISE = 900000000000;

    /** @var string invoice|quotation */
    public $type;
    /** @var array organization profile */
    public $org;
    /** @var array application settings */
    public $settings;

    public $number      = '';
    public $date        = '';   // Y-m-d
    public $invoice_title = 'INVOICE';
    public $vendor_code = '';
    public $declaration = '';
    public $po_number   = '';   // invoice only
    public $subject     = '';   // quotation only
    public $work_for    = '';   // invoice subject/location line
    public $reference   = '';   // quotation only
    public $valid_until = '';   // quotation only (Y-m-d)
    public $tax_type    = self::TAX_CGST_SGST;

    /** @var array{name:string,attention:string,address:string,gstin:string,pan:string,place_of_supply:string,state_code:string} */
    public $customer = [
        'name' => '', 'attention' => '', 'address' => '', 'gstin' => '', 'pan' => '', 'place_of_supply' => '', 'state_code' => '',
    ];

    /** @var array{name:string,attention:string,address:string} */
    public $copy_to = ['name' => '', 'attention' => '', 'address' => ''];

    /** @var array<int,array> */
    public $items = [];

    /** @var string[] terms / notes, one per line */
    public $terms = [];

    /** @var array calculated totals */
    public $totals = [];

    /** @var array<int,array> HSN/SAC wise tax summary */
    public $hsn_summary = [];

    /** @var string */
    public $amount_in_words = '';

    /** @var array<string,string> field => message */
    public $errors = [];

    private function __construct(string $type, array $org, array $settings)
    {
        $this->type     = $type;
        $this->org      = $org;
        $this->settings = $settings;
        $this->vendor_code = (string) ($org['vendor_code'] ?? '');
    }

    // ------------------------------------------------------------------
    // Factories
    // ------------------------------------------------------------------

    /**
     * A blank document pre-filled with sensible defaults for the entry form.
     */
    public static function defaults(string $type, array $org, array $settings): self
    {
        $doc  = new self($type, $org, $settings);
        $today = new DateTime('today');

        $doc->date   = $today->format('Y-m-d');
        $doc->number = self::suggestedNumber($type, $org, $today);

        if ($type === self::TYPE_QUOTATION) {
            $validity         = (int) ($settings['quotation_validity_days'] ?? 30);
            $doc->valid_until = (clone $today)->modify('+' . $validity . ' days')->format('Y-m-d');
            $doc->customer    = array_merge($doc->customer, $settings['quotation_customer'] ?? []);
            $doc->terms       = $org['quotation_terms'] ?? [];
        } else {
            $doc->customer = array_merge($doc->customer, $settings['invoice_customer'] ?? []);
            $doc->copy_to  = array_merge($doc->copy_to, $settings['invoice_copy_to'] ?? []);
            $doc->invoice_title = (string) ($settings['default_invoice_title'] ?? 'INVOICE');
            $doc->terms    = $org['invoice_terms'] ?? [];
            $doc->declaration = $org['invoice_declaration'] ?? '';
        }

        $doc->items = [self::blankItem($settings)];
        $doc->calculate();
        return $doc;
    }

    /**
     * Build a document from submitted form data.
     */
    public static function fromRequest(string $type, array $org, array $settings, array $post): self
    {
        $doc = new self($type, $org, $settings);

        $doc->number      = mb_substr(post_string($post, 'number'), 0, 40);
        $doc->date        = post_string($post, 'date');
        $doc->invoice_title = post_string($post, 'invoice_title');
        if ($doc->isInvoice()) {
            // Keep the model in ISO format and validate the actual calendar date below.
            $doc->date = preg_replace('/^(\d{2})-(\d{2})-(\d{4})$/', '$3-$2-$1', $doc->date);
            $doc->vendor_code = mb_substr(post_string($post, 'vendor_code'), 0, 30);
            $doc->declaration = post_string($post, 'declaration');
        }
        $doc->po_number   = mb_substr(post_string($post, 'po_number'), 0, 60);
        $doc->subject     = mb_substr(post_string($post, 'subject'), 0, 200);
        $doc->work_for    = mb_substr(post_string($post, 'work_for'), 0, 160);
        $doc->reference   = mb_substr(post_string($post, 'reference'), 0, 120);
        $doc->valid_until = post_string($post, 'valid_until');
        if ($doc->isQuotation() && $doc->valid_until === '' && self::isValidDate($doc->date)) {
            $validity         = (int) ($settings['quotation_validity_days'] ?? 30);
            $doc->valid_until = (new DateTime($doc->date))->modify('+' . $validity . ' days')->format('Y-m-d');
        }
        $doc->tax_type    = post_string($post, 'tax_type', $doc->isQuotation() ? self::TAX_CGST_SGST : '');

        $customer = isset($post['customer']) && is_array($post['customer']) ? $post['customer'] : [];
        foreach (array_keys($doc->customer) as $key) {
            $doc->customer[$key] = mb_substr(post_string($customer, $key), 0, $key === 'address' ? 500 : 120);
        }

        $copyTo = isset($post['copy_to']) && is_array($post['copy_to']) ? $post['copy_to'] : [];
        foreach (array_keys($doc->copy_to) as $key) {
            $doc->copy_to[$key] = mb_substr(post_string($copyTo, $key), 0, $key === 'address' ? 500 : 120);
        }
        $doc->customer['gstin'] = strtoupper(str_replace(' ', '', $doc->customer['gstin']));

        // Terms: one per line, empty lines dropped
        $termsRaw   = post_string($post, 'terms');
        $doc->terms = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $termsRaw)), 'strlen'));

        // Line items (parallel arrays)
        $columns = ['description', 'hsn', 'sor', 'qty', 'unit', 'rate', 'gst_rate'];
        $rows    = [];
        $count   = 0;
        foreach ($columns as $col) {
            $values = isset($post[$col]) && is_array($post[$col]) ? array_values($post[$col]) : [];
            $count  = max($count, count($values));
            $rows[$col] = $values;
        }

        for ($i = 0; $i < $count; $i++) {
            $item = [];
            foreach ($columns as $col) {
                $item[$col] = isset($rows[$col][$i]) && !is_array($rows[$col][$i]) ? trim((string) $rows[$col][$i]) : '';
            }
            // Skip rows the user left completely empty
            if ($doc->isQuotation() && $item['description'] === '' && $item['qty'] === '' && $item['rate'] === '' && $item['hsn'] === '' && $item['sor'] === '') {
                continue;
            }
            $doc->items[] = [
                'description' => mb_substr($item['description'], 0, 500),
                'hsn'         => mb_substr(preg_replace('/\s+/', '', $item['hsn']), 0, 10),
                'sor'         => mb_substr($item['sor'], 0, 30),
                'qty'         => $item['qty'],
                'unit'        => mb_substr($item['unit'], 0, 12),
                'rate'        => $item['rate'],
                'gst_rate'    => $item['gst_rate'],
            ];
        }

        $doc->validate();
        // Reject missing columns instead of pairing a price with the wrong description.
        foreach ($rows as $column => $values) {
            if ($doc->isQuotation() && !$values && in_array($column, ['hsn', 'sor', 'unit'], true)) {
                continue;
            }
            if (count($values) !== $count || ($count && array_keys($post[$column]) !== array_keys($post['description']))) {
                $doc->errors['items'] = 'Some item fields were not received. Check all rows before generating the PDF.';
                break;
            }
        }
        $doc->calculate();
        return $doc;
    }

    public static function blankItem(array $settings): array
    {
        return [
            'description' => '',
            'hsn'         => '',
            'sor'         => '',
            'qty'         => '1',
            'unit'        => $settings['default_unit'] ?? 'Nos',
            'rate'        => '',
            'gst_rate'    => (string) ($settings['default_gst_rate'] ?? 18),
        ];
    }

    // ------------------------------------------------------------------
    // Validation
    // ------------------------------------------------------------------

    public function validate(): bool
    {
        $this->errors = [];
        $label        = $this->isInvoice() ? 'Invoice' : 'Quotation';

        if (!preg_match('/\S/u', $this->number)) {
            $this->errors['number'] = $label . ' number is required.';
        } elseif ($this->isInvoice() && substr($this->number, -1) === '/') {
            $this->errors['number'] = 'Complete the invoice number after the prefix.';
        }

        if (!self::isValidDate($this->date)) {
            $this->errors['date'] = 'Please enter a valid ' . strtolower($label) . ' date.';
        }

        if ($this->isQuotation()) {
            if (!preg_match('/\S/u', $this->subject)) {
                $this->errors['subject'] = 'Subject is required for a quotation.';
            }
            if ($this->valid_until !== '' && !self::isValidDate($this->valid_until)) {
                $this->errors['valid_until'] = 'Please enter a valid date.';
            } elseif ($this->valid_until !== '' && $this->valid_until < $this->date) {
                $this->errors['valid_until'] = 'Validity cannot end before the quotation date.';
            }
        }

        if ($this->isInvoice()) {
            if (!preg_match('/\S/u', $this->subject)) {
                $this->errors['subject'] = 'Please enter the invoice subject.';
            }
            if (!in_array($this->invoice_title, ['INVOICE', 'PROFORMA INVOICE'], true)) {
                $this->errors['invoice_title'] = 'Select an invoice type.';
            }
            $required = [
                'vendor_code' => [$this->vendor_code, 'Vendor code'],
                'po_number' => [$this->po_number, 'Purchase order number'],
                'work_for' => [$this->work_for, 'Location / site'],
                'customer.address' => [$this->customer['address'], 'Billing address'],
                'customer.place_of_supply' => [$this->customer['place_of_supply'], 'Place of supply'],
                'customer.gstin' => [$this->customer['gstin'], 'Customer GSTIN'],
                'customer.pan' => [$this->customer['pan'], 'Customer PAN'],
                'copy_to.attention' => [$this->copy_to['attention'], 'Copy recipient'],
                'copy_to.name' => [$this->copy_to['name'], 'Copy company'],
                'copy_to.address' => [$this->copy_to['address'], 'Copy address'],
                'terms' => [implode('', $this->terms), 'Terms'],
                'declaration' => [$this->declaration, 'Declaration'],
            ];
            foreach ($required as $key => [$value, $name]) {
                if (!preg_match('/\S/u', $value)) {
                    $this->errors[$key] = $name . ' is required.';
                }
            }
        }

        if (!in_array($this->tax_type, [self::TAX_CGST_SGST, self::TAX_IGST], true)) {
            $this->errors['tax_type'] = 'Select a tax calculation method.';
        }
        if (count($this->terms) > self::MAX_TERMS) {
            $this->errors['terms'] = 'Enter at most ' . self::MAX_TERMS . ' non-empty terms.';
        }
        if (count($this->items) > self::MAX_ITEMS) {
            $this->errors['items'] = 'A document can contain at most ' . self::MAX_ITEMS . ' items.';
        }

        if (!preg_match('/\S/u', $this->customer['name'])) {
            $this->errors['customer.name'] = 'Customer name is required.';
        }
        if ($this->customer['gstin'] !== '' && !preg_match('/^[0-9]{2}[A-Z0-9]{13}$/', $this->customer['gstin'])) {
            $this->errors['customer.gstin'] = 'GSTIN must be 15 characters (e.g. 27AAACB2902M1ZT).';
        }

        if (count($this->items) === 0) {
            $this->errors['items'] = 'Add at least one line item.';
        }

        foreach ($this->items as $index => $item) {
            $row = $index + 1;
            if (!preg_match('/\S/u', $item['description'])) {
                $this->errors['items.' . $index . '.description'] = 'Row ' . $row . ': description is required.';
            }
            if ($this->isInvoice()) {
                if ($item['hsn'] === '') {
                    $this->errors["items.$index.hsn"] = "Row $row: HSN/SAC is required.";
                }
                if (!preg_match('/\S/u', $item['sor'])) {
                    $this->errors["items.$index.sor"] = "Row $row: SOR number is required.";
                }
                if (!in_array($item['unit'], $this->settings['units'] ?? ['Nos'], true)) {
                    $this->errors["items.$index.unit"] = "Row $row: select a unit.";
                }
            }
            $qty = self::scaled($item['qty'], 3);
            $rate = self::scaled($item['rate'], 2);
            $gst = self::scaled($item['gst_rate'], 2);
            if (!$qty) {
                $this->errors["items.$index.qty"] = "Row $row: enter a positive quantity with up to three decimal places.";
            }
            if ($rate === null) {
                $this->errors["items.$index.rate"] = "Row $row: enter a non-negative rate with up to two decimal places.";
            } elseif ($qty && $qty * $rate > self::MAX_LINE_PAISE * 1000) {
                $this->errors["items.$index.rate"] = "Row $row: taxable amount exceeds the supported range.";
            }
            if ($gst === null || $gst > 10000 || ($this->isInvoice() && !in_array($gst / 100, $this->settings['gst_rates'] ?? [0, 5, 12, 18, 28]))) {
                $this->errors["items.$index.gst_rate"] = "Row $row: select a valid GST rate.";
            }
            if ($item['hsn'] !== '' && !preg_match('/^[0-9]{2,8}$/', $item['hsn'])) {
                $this->errors['items.' . $index . '.hsn'] = 'Row ' . $row . ': HSN/SAC must be 2 to 8 digits.';
            }
        }

        return empty($this->errors);
    }

    public function isValid(): bool
    {
        return empty($this->errors);
    }

    // ------------------------------------------------------------------
    // Calculation
    // ------------------------------------------------------------------

    /** Parse a non-negative decimal without converting it to a binary float. */
    private static function scaled(string $value, int $places): ?int
    {
        if (!preg_match('/^(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)$/D', $value)) {
            return null;
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $fraction = rtrim($fraction, '0');
        $digits = ltrim($whole . str_pad($fraction, $places, '0'), '0');
        if (strlen($fraction) > $places || strlen($digits) > 12) {
            return null;
        }
        return (int) $digits;
    }

    /** Keep monetary arithmetic in paise until the presentation boundary. */
    public function calculate(): void
    {
        $subtotal = $tax = 0;
        $groups = [];
        foreach ($this->items as $i => $item) {
            $qty = self::scaled($item['qty'], 3) ?? 0;
            $rate = self::scaled($item['rate'], 2) ?? 0;
            $gst = self::scaled($item['gst_rate'], 2) ?? 0;
            // Invalid values can be redisplayed, but never reach a PDF.
            $product = $qty * $rate;
            $taxable = $product <= self::MAX_LINE_PAISE * 1000 ? intdiv($product + 500, 1000) : 0;
            $gstAmount = $gst <= 10000 ? intdiv($taxable * $gst + 5000, 10000) : 0;

            $this->items[$i]['qty_num'] = $qty / 1000;
            $this->items[$i]['rate_num'] = $rate / 100;
            $this->items[$i]['gst_rate_num'] = $gst / 100;
            $this->items[$i]['taxable'] = $taxable / 100;
            $this->items[$i]['gst_amount'] = $gstAmount / 100;
            $this->items[$i]['line_total'] = ($taxable + $gstAmount) / 100;

            $subtotal += $taxable;
            $tax += $gstAmount;
            $hsn = $item['hsn'] !== '' ? $item['hsn'] : '-';
            $key = $hsn . '|' . $gst;
            if (!isset($groups[$key])) {
                $groups[$key] = ['hsn' => $hsn, 'rate' => $gst / 100, 'taxable' => 0, 'tax' => 0];
            }
            $groups[$key]['taxable'] += $taxable;
            $groups[$key]['tax'] += $gstAmount;
        }

        $split = $this->tax_type === self::TAX_CGST_SGST;
        $grand = $subtotal + $tax;
        $payable = intdiv($grand + 50, 100);
        $cgst = $split ? intdiv($tax + 1, 2) : 0;
        $this->totals = [
            'subtotal' => $subtotal / 100,
            'tax' => $tax / 100,
            'cgst' => $cgst / 100,
            'sgst' => $split ? ($tax - $cgst) / 100 : 0,
            'igst' => $split ? 0 : $tax / 100,
            'grand_total' => $grand / 100,
            'round_off' => ($payable * 100 - $grand) / 100,
            'payable' => $payable,
        ];

        // Alternate the extra paise across odd groups, starting with CGST.
        $this->hsn_summary = [];
        $carry = 1;
        foreach ($groups as $g) {
            $central = $split ? intdiv($g['tax'] + $carry, 2) : 0;
            $carry = ($g['tax'] + $carry) % 2;
            $g['cgst_rate'] = $g['sgst_rate'] = $split ? $g['rate'] / 2 : 0;
            $g['cgst_amount'] = $central / 100;
            $g['sgst_amount'] = $split ? ($g['tax'] - $central) / 100 : 0;
            $g['igst_rate'] = $split ? 0 : $g['rate'];
            $g['igst_amount'] = $split ? 0 : $g['tax'] / 100;
            $g['taxable'] /= 100;
            $g['tax'] /= 100;
            $this->hsn_summary[] = $g;
        }
        $this->amount_in_words = amount_in_words($payable, $this->settings['currency_name'] ?? 'Rupees');
    }

    // ------------------------------------------------------------------
    // Presentation helpers
    // ------------------------------------------------------------------

    public function isInvoice(): bool
    {
        return $this->type === self::TYPE_INVOICE;
    }

    public function isQuotation(): bool
    {
        return $this->type === self::TYPE_QUOTATION;
    }

    public function typeLabel(): string
    {
        return $this->isInvoice() ? 'Invoice' : 'Quotation';
    }

    public function title(): string
    {
        return $this->isInvoice()
            ? $this->invoice_title
            : ($this->settings['quotation_title'] ?? 'QUOTATION');
    }

    /**
     * File name of the generated PDF, e.g. "Friends-Enterprises-Invoice-FE-INV-26-27-001.pdf".
     */
    public function fileName(): string
    {
        return safe_filename($this->org['name'] . '-' . $this->typeLabel() . '-' . $this->number) . '.pdf';
    }

    public function invoiceDateLabel(): string
    {
        return preg_replace('/^(\d{4})-(\d{2})-(\d{2})$/', '$3-$2-$1', $this->date);
    }

    public static function suggestedNumber(string $type, array $org, DateTimeInterface $date): string
    {
        $numbering = $org['numbering'];
        if ($type === self::TYPE_INVOICE && !empty($numbering['monthly_invoice'])) {
            return $numbering['invoice_prefix'] . $date->format('ym') . '-I' . random_int(100, 999);
        }

        // Other series use the Indian financial year (Apr–Mar).
        $year  = (int) $date->format('Y');
        $month = (int) $date->format('n');
        $start = $month >= 4 ? $year : $year - 1;
        $fy    = substr((string) $start, -2) . '-' . substr((string) ($start + 1), -2);
        $key   = $type === self::TYPE_INVOICE ? 'invoice_prefix' : 'quotation_prefix';
        return ($numbering[$key] ?? '') . $fy . '/';
    }

    /**
     * Number of blank rows to pad into the PDF items table.
     */
    public function paddingRows(): int
    {
        $min = (int) ($this->settings['min_item_rows'] ?? 0);
        if ($this->isQuotation()) {
            $min -= 3; // quotation carries the subject/intro block, keep a single page for typical documents
        }
        return max(0, $min - count($this->items));
    }

    /**
     * Human readable GST rate ("18" or "2.5").
     */
    public static function rateLabel($rate): string
    {
        $rate = (float) $rate;
        return rtrim(rtrim(number_format($rate, 3, '.', ''), '0'), '.');
    }

    /**
     * Quantity formatted without needless decimals.
     */
    public static function qtyLabel($qty): string
    {
        $qty = (float) $qty;
        return rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.');
    }

    private static function isValidDate(string $value): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $value);
        if (!$dt || $dt->format('Y-m-d') !== $value) {
            return false;
        }
        $year = (int) $dt->format('Y');
        return $year >= 2000 && $year <= 2100;
    }
}
