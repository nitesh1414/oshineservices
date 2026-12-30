<?php
$c = $doc->customer; $copy = $doc->copy_to; $t = $doc->totals;
$igst = $doc->tax_type === Document::TAX_IGST;
$compact = count($doc->items) + count($doc->hsn_summary) > 7;
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">
<title><?= e($doc->title() . ' ' . $doc->number) ?></title>
<style><?= render_template('pdf/invoice_styles', ['compact' => $compact]) ?></style></head><body>
<div class="invoice-title"><?= e($doc->title()) ?></div>
<table class="top frame"><tr><td class="org">
    <div class="org-brand">
        <?php if (!empty($org['invoice_wordmark'])): ?>
            <?php foreach ($org['invoice_wordmark'] as $path): ?>
                <img src="<?= image_data_uri($path) ?>" alt="">
            <?php endforeach; ?>
        <?php else: ?>
            <?php if ($logo !== ''): ?><img src="<?= $logo ?>" alt=""><?php endif; ?>
            <span><?= e($org['name']) ?></span>
        <?php endif; ?>
    </div>
    <div class="address"><?= e($org['address']) ?></div>
    <table class="org-meta">
        <tr>
            <td>Phone no. <?= e($org['phone']) ?><br>email: <?= e($org['email']) ?></td>
            <td>BPCL Vendor Code <em><?= e($doc->vendor_code !== '' ? $doc->vendor_code : '—') ?></em></td>
        </tr>
        <tr>
            <td>State: <?= e($org['state']) ?>, Code: <?= e($org['state_code']) ?></td>
            <td>GSTIN: <?= e($org['gstin']) ?></td>
        </tr>
    </table>
</td><td class="doc-meta">
    <div><span>Invoice no.</span><b class="invoice-number<?= mb_strlen($doc->number) > 28 ? ' long' : '' ?>"><?= e($doc->number) ?></b></div>
    <div><span>Invoice Date</span><b><?= e($doc->invoiceDateLabel()) ?></b></div>
    <div><span>PO No.</span><b><?= e($doc->po_number) ?></b></div>
</td></tr></table>
<table class="parties frame joined"><tr class="party-head"><th>Bill To</th><th>Copy To</th><th></th></tr><tr>
    <td><strong><?= e($c['name']) ?></strong><div><?= $c['address'] !== '' ? nl2br_e($c['address']) : '&mdash;' ?></div></td>
    <td><?php if ($copy['attention'] !== ''): ?><strong><?= e($copy['attention']) ?></strong><?php endif; ?><div><?= e($copy['name']) ?></div><div><?= $copy['address'] !== '' ? nl2br_e($copy['address']) : '' ?></div></td>
    <td class="tax-party"><b>Place of supply:</b><br><?= e($c['place_of_supply']) ?><br><br><b>BPCL GSTIN:</b> <?= e($c['gstin']) ?><br><br><b>BPCL PAN:</b> <?= e($c['pan']) ?></td>
</tr></table>
<table class="subject frame gap">
    <tr><th rowspan="2">Subject</th><td class="label">work -</td><td><?= e($doc->subject) ?></td></tr>
    <tr><td class="label">at -</td><td><?= e($doc->work_for) ?></td></tr>
</table>
<div class="invoice-items">
<table class="items"><thead><tr><th>HSN/SAC No.</th><th>SOR No.</th><th class="desc">Item Description</th><th>Rate</th><th>Unit</th><th>Quantity</th><th>Taxable Amount</th></tr></thead><tbody>
<?php foreach ($doc->items as $item): ?><tr><td><?= e($item['hsn']) ?></td><td><?= e($item['sor']) ?></td><td class="desc"><?= nl2br_e($item['description']) ?></td><td><?= e(money($item['rate_num'])) ?></td><td><?= e($item['unit']) ?></td><td><?= e(Document::qtyLabel($item['qty_num'])) ?></td><td><?= e(money($item['taxable'])) ?></td></tr><?php endforeach; ?>
</tbody></table>
</div>
<div class="invoice-bottom">
<table class="hsn frame"><thead><tr><th rowspan="2">HSN/SAC.</th><th rowspan="2">Taxable Value</th><?php if ($igst): ?><th colspan="2">Integrated Tax (IGST)</th><?php else: ?><th colspan="2">Central Tax (CGST)</th><th colspan="2">State Tax (SGST)</th><?php endif; ?></tr><tr><?php if ($igst): ?><th>Rate</th><th>Amount</th><?php else: ?><th>Rate</th><th>Amount</th><th>Rate</th><th>Amount</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($doc->hsn_summary as $g): ?><tr><td><?= e($g['hsn']) ?></td><td><?= e(money($g['taxable'])) ?></td><?php if ($igst): ?><td><?= e(Document::rateLabel($g['igst_rate'])) ?>%</td><td><?= e(money($g['igst_amount'])) ?></td><?php else: ?><td><?= e(Document::rateLabel($g['cgst_rate'])) ?>%</td><td><?= e(money($g['cgst_amount'])) ?></td><td><?= e(Document::rateLabel($g['sgst_rate'])) ?>%</td><td><?= e(money($g['sgst_amount'])) ?></td><?php endif; ?></tr><?php endforeach; ?>
<tr class="total"><td>Total Amount</td><td><?= e(money($t['subtotal'])) ?></td><?php if ($igst): ?><td></td><td><?= e(money($t['igst'])) ?></td><?php else: ?><td></td><td><?= e(money($t['cgst'])) ?></td><td></td><td><?= e(money($t['sgst'])) ?></td><?php endif; ?></tr></tbody></table>
<table class="summary frame gap"><tr><td class="bank"><h3>Bank Details</h3><table><tr><th>Bank Name:</th><td><?= e($org['bank']['bank_name']) ?></td></tr><tr><th>Branch Name:</th><td><?= e($org['bank']['branch']) ?></td></tr><tr><th>Account no.:</th><td><?= e($org['bank']['account_no']) ?></td></tr><tr><th>IFSC Code:</th><td><?= e($org['bank']['ifsc']) ?></td></tr></table></td>
<td class="totals"><table>
    <tr><th>Total Taxable Amount</th><td><?= e(money($t['subtotal'])) ?></td></tr>
    <tr><th>Total Tax Amount</th><td><?= e(money($t['tax'])) ?></td></tr>
    <tr><th>Round Off</th><td><?= e($doc->apply_round_off ? money($t['round_off']) : $settings['currency_symbol'] . ' 0.0') ?></td></tr>
    <tr class="final"><th>Final Amount</th><td><?= e(money($t['payable'])) ?></td></tr>
</table></td></tr></table>
<table class="footer-block"><tr>
    <td class="terms">
        <?php foreach ($doc->terms as $i => $term): ?>
            <div><?= $i + 1 ?>. <?= e($term) ?></div>
        <?php endforeach; ?>
        <?php if ($doc->declaration !== ''): ?>
            <div class="declaration"><?= nl2br_e($doc->declaration) ?></div>
        <?php endif; ?>
        <strong>THANK YOU FOR YOUR BUSINESS!</strong>
    </td>
    <td class="sign">
        <div class="seal">
            <?php if ($doc->include_seal && $stamp !== ''): ?><img src="<?= $stamp ?>" alt=""><?php endif; ?>
        </div>
        <div><?= e($org['signatory']) ?></div>
    </td>
</tr></table>
</div>
</body></html>
