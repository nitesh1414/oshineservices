<?php
$units = $settings['units'] ?? ['Nos'];
$gstRates = $settings['gst_rates'] ?? [0, 5, 12, 18, 28];
$unit = $item['unit'] ?? ($settings['default_unit'] ?? 'Nos');
$gst = $item['gst_rate'] !== '' ? (string) (float) $item['gst_rate'] : (string) ($settings['default_gst_rate'] ?? 18);
?>
<tr class="item-row">
    <td><input required class="f-hsn" name="hsn[]" value="<?= e($item['hsn']) ?>" aria-label="HSN/SAC No." maxlength="8" inputmode="numeric" pattern="[0-9]{2,8}" title="Enter 2 to 8 digits" placeholder="Enter code"></td>
    <td><?= render_template('forms/_sor_select', ['item' => $item, 'options' => $settings['sor_options'], 'invoice' => true]) ?></td>
    <td><textarea class="f-desc" name="description[]" autocapitalize="off" rows="2" maxlength="500" required placeholder="Item description"><?= e($item['description']) ?></textarea></td>
    <td><input class="f-rate" type="number" name="rate[]" value="<?= e($item['rate']) ?>" min="0" step="0.01" required placeholder="0.00"></td>
    <td><select required class="f-unit" name="unit[]">
            <option value="" hidden<?= $unit === '' ? ' selected' : '' ?>></option><?php foreach ($units as $u): ?><option value="<?= e($u) ?>"<?= $u === $unit ? ' selected' : '' ?>><?= e($u) ?></option><?php endforeach; ?></select></td>
    <td><input class="f-qty" type="number" name="qty[]" value="<?= e($item['qty']) ?>" min="0.001" step="0.001" required></td>
    <td><span class="c-taxable">0.00</span><span class="invoice-gst-inline">GST <select required class="f-gst" name="gst_rate[]"><?php foreach ($gstRates as $r): ?><option value="<?= e((string) $r) ?>"<?= (string) (float) $r === $gst ? ' selected' : '' ?>><?= e((string) $r) ?>%</option><?php endforeach; ?></select></span><span class="c-gst visually-hidden">0.00</span><span class="c-total visually-hidden">0.00</span></td>
    <td><button type="button" class="btn-remove" title="Remove item" aria-label="Remove item">×</button></td>
</tr>
