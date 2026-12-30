<?php
// Run with: php tests/documents.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('APP_ROOT', dirname(__DIR__) . '/documents');
require APP_ROOT . '/includes/helpers.php';
require APP_ROOT . '/includes/Document.php';
$settings = require APP_ROOT . '/config/settings.php';
$organizations = require APP_ROOT . '/config/organizations.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function build(array $input, string $type = 'invoice', int $id = 2): Document
{
    global $settings, $organizations;
    return Document::fromRequest($type, $organizations[$id], $settings, $input);
}

function checkSummary(Document $doc): void
{
    check($doc->isValid(), implode(' ', $doc->errors));
    foreach (['cgst', 'sgst', 'igst'] as $column) {
        $sum = array_sum(array_column($doc->hsn_summary, $column . '_amount'));
        check(round($sum * 100) === round($doc->totals[$column] * 100), "Mismatch in $column");
    }
    foreach ($doc->hsn_summary as $group) {
        $sum = $group['cgst_amount'] + $group['sgst_amount'] + $group['igst_amount'];
        check(round($sum * 100) === round($group['tax'] * 100), 'HSN group tax mismatch');
    }
}

$input = [
    'number' => 'INV/001', 'date' => '2026-01-01', 'invoice_title' => 'INVOICE',
    'vendor_code' => '123', 'subject' => 'Printing', 'work_for' => 'Site',
    'customer' => ['name' => 'Customer', 'address' => 'Street', 'place_of_supply' => 'City',
                   'gstin' => '27ABCDE1234F1Z0', 'pan' => 'ABCDE1234F'],
    'copy_to' => ['name' => 'Office', 'attention' => 'Manager', 'address' => 'Street'],
    'terms' => 'Term', 'declaration' => 'Declaration', 'tax_type' => 'cgst_sgst',
    'description' => ['Sample'], 'qty' => ['7.3'], 'rate' => ['1.45'], 'gst_rate' => ['18'],
    'hsn' => ['9901'], 'sor' => ['001'], 'unit' => ['Nos'],
];
foreach ($organizations as $org) {
    $invoice = Document::defaults(Document::TYPE_INVOICE, $org, $settings);
    check($invoice->include_seal, 'New invoices should include the company seal by default');
    check($invoice->number === '' && !$invoice->apply_round_off, 'New invoice must start blank and unrounded');
    $quotation = Document::defaults(Document::TYPE_QUOTATION, $org, $settings);
    check(strpos($quotation->number, $org['numbering']['quotation_prefix']) === 0, 'Missing quotation prefix');
}
foreach (['INVOICE', 'PROFORMA INVOICE'] as $title) {
    $form = array_replace($input, ['invoice_title' => $title]);
    $exact = build($form);
    check(!$exact->include_seal, "$title ignored an unchecked company seal");
    check(build($form + ['include_seal' => '1'])->include_seal, "$title lost the selected company seal");
    check($exact->isValid(), "$title rejected without PO");
    check(build($form + ['po_number' => '  '])->isValid(), "$title rejected a blank PO");
    check(build($form + ['po_number' => 'PO-01'])->po_number === 'PO-01', "$title lost a supplied PO");
    check($exact->totals['payable'] === 12.5 && $exact->totals['round_off'] === 0, "$title rounded without opt-in");
    check($exact->amount_in_words === 'Rupees Twelve and Paise Fifty Only', "$title lost paise in words");
    $rounded = build($form + ['apply_round_off' => '1']);
    check($rounded->totals['payable'] === 13 && $rounded->totals['round_off'] === 0.5, "$title failed to round up");
    check($exact->hsn_summary === $rounded->hsn_summary, "$title rounding changed the tax breakdown");
    $down = build(array_replace($form, ['apply_round_off' => '1', 'qty' => ['1'], 'rate' => ['12.49'], 'gst_rate' => ['0']]));
    check($down->totals['payable'] === 12 && $down->totals['round_off'] === -0.49, "$title failed to round down");
    foreach ($form as $field => $value) {
        $missing = $form;
        unset($missing[$field]);
        check(!build($missing)->isValid(), "$title accepted missing $field");
        if ($field === 'sor') {
            $custom = build(array_replace($form, ['sor' => ['']]));
            check($custom->isValid() && $custom->items[0]['sor'] === '', "$title rejected a custom item");
            check($custom->totals === $exact->totals, "$title changed totals for a custom item");
            continue;
        }
        foreach (is_array($value) ? array_keys($value) : [null] as $key) {
            $blank = $form;
            if ($key === null) {
                $blank[$field] = '  ';
            } else {
                $blank[$field][$key] = '  ';
            }
            check(!build($blank)->isValid(), "$title accepted blank $field $key");
        }
    }
}
foreach (['invoice', 'quotation'] as $type) {
    foreach ([1, 2] as $id) {
        $doc = build($input, $type, $id);
        checkSummary($doc);
        check($doc->totals['subtotal'] === 10.59 && $doc->totals['tax'] === 1.91, 'Half paise rounding');
        check($doc->totals['payable'] === ($type === 'invoice' ? 12.5 : 13), "Incorrect default payable for $type");
    }
    $rows = $input;
    foreach (['description', 'hsn', 'sor', 'qty', 'unit', 'rate', 'gst_rate'] as $field) {
        $rows[$field] = array_fill(0, 2, $input[$field][0]);
    }
    $rows['sor'] = ['', 'CUSTOM-01'];
    $mixed = build($rows, $type);
    check($mixed->isValid() && array_column($mixed->items, 'sor') === $rows['sor'], "$type lost custom SOR values");
    $rows['qty'] = ['1', '1'];
    $rows['rate'] = ['10.50', '10.50'];
    $rows['hsn'] = ['9901', '9902'];
    $doc = build($rows, $type);
    checkSummary($doc);
    check(array_column($doc->hsn_summary, 'cgst_amount') === [0.95, 0.94], 'Odd paise allocation');
    check($doc->totals['cgst'] === 1.89 && $doc->totals['sgst'] === 1.89, 'Incorrect tax split');
    $rows['tax_type'] = 'igst';
    $doc = build($rows, $type);
    checkSummary($doc);
    check($doc->totals['igst'] === 3.78, 'Incorrect IGST');
    $rows['tax_type'] = 'cgst_sgst';
    for ($i = 2; $i < 101; $i++) {
        foreach (['description', 'sor', 'unit'] as $field) {
            $rows[$field][] = $input[$field][0];
        }
        $rows['hsn'][] = (string) (9900 + $i % 9);
        $rows['qty'][] = '1.001';
        $rows['rate'][] = '5.50';
        $rows['gst_rate'][] = (string) [0, 5, 12, 18, 28][$i % 5];
        if ($i < 100) {
            checkSummary(build($rows, $type));
        }
    }
    $doc = build($rows, $type);
    check(isset($doc->errors['items']) && count($doc->items) === 101, 'Row overflow');
    $doc = build(array_replace($input, ['terms' => implode("\n", range(1, 16))]), $type);
    check(isset($doc->errors['terms']) && count($doc->terms) === 16, 'Term overflow');
    foreach (['qty' => ['0', '-1', '1.2345', '1e5'], 'rate' => ['-0.01', '0.005', '1e100', '9999999999']] as $field => $bad) {
        foreach ($bad as $value) {
            check(!build(array_replace($input, [$field => [$value]]), $type)->isValid(), "Accepted $field $value");
        }
    }
    checkSummary(build(array_replace($input, ['qty' => ['0.001'], 'rate' => ['0'], 'gst_rate' => ['0']]), $type));
}
$quote = ['number' => 'Q/1', 'subject' => 'Print', 'date' => '2026-01-01', 'customer' => ['name' => 'Customer'],
          'qty' => ['1'], 'rate' => ['10'], 'gst_rate' => ['18'], 'description' => ['Sample']];
check(build($quote, 'quotation')->isValid(), 'Invoice requirements applied to quotation');
check(!build($quote + ['valid_until' => '2025-12-31'], 'quotation')->isValid(), 'Expired quote accepted');
check(!build(array_replace($input, ['number' => 'FE/INV/26-27/']))->isValid(), 'Incomplete invoice number');
echo "Document regression checks passed.\n";
