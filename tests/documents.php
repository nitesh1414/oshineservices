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
    'vendor_code' => '123', 'po_number' => 'PO-01', 'subject' => 'Printing', 'work_for' => 'Site',
    'customer' => ['name' => 'Customer', 'address' => 'Street', 'place_of_supply' => 'City',
                   'gstin' => '27ABCDE1234F1Z0', 'pan' => 'ABCDE1234F'],
    'copy_to' => ['name' => 'Office', 'attention' => 'Manager', 'address' => 'Street'],
    'terms' => 'Term', 'declaration' => 'Declaration', 'tax_type' => 'cgst_sgst',
    'description' => ['Sample'], 'qty' => ['7.3'], 'rate' => ['1.45'], 'gst_rate' => ['18'],
    'hsn' => ['9901'], 'sor' => ['001'], 'unit' => ['Nos'],
];
foreach (['INVOICE', 'PROFORMA INVOICE'] as $title) {
    $form = array_replace($input, ['invoice_title' => $title]);
    check(build($form)->isValid(), "Valid $title rejected");
    foreach ($form as $field => $value) {
        $missing = $form;
        unset($missing[$field]);
        check(!build($missing)->isValid(), "$title accepted missing $field");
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
        check($doc->totals['subtotal'] === 10.59 && $doc->totals['tax'] === 1.91
            && $doc->totals['payable'] === 13 && $doc->totals['round_off'] === 0.5, 'Half paise rounding');
    }
    $rows = $input;
    foreach (['description', 'hsn', 'sor', 'qty', 'unit', 'rate', 'gst_rate'] as $field) {
        $rows[$field] = array_fill(0, 2, $input[$field][0]);
    }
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
