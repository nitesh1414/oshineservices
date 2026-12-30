<?php
// Restore the matching variant after a validation error, preserving manual edits.
$selected = null;
foreach ($options as $key => $option) {
    if ($item['sor'] === $option['number']) {
        $selected = $selected ?? $key;
        if (str_replace("\r\n", "\n", $item['description']) === $option['description']) {
            $selected = $key;
            break;
        }
    }
}
?>
<select class="<?= $invoice ? '' : 'form-select form-select-sm ' ?>f-sor" aria-label="SOR No. (optional)">
    <option value="">Custom item</option>
    <?php foreach ($options as $key => $option): ?>
        <option value="<?= e($option['number']) ?>"
                data-description="<?= e($option['description']) ?>"
                data-unit="<?= e($option['unit']) ?>"
                data-rate="<?= e($option['rate']) ?>"<?= $selected === $key ? ' selected' : '' ?>><?= e($option['number'] . (isset($option['label']) ? ' – ' . $option['label'] : '')) ?></option>
    <?php endforeach; ?>
</select>
<input type="text" name="sor[]" class="<?= $invoice ? '' : 'form-control form-control-sm ' ?>f-custom-sor"
       value="<?= e($item['sor']) ?>" size="10" maxlength="30" aria-label="Custom SOR No. (optional)"
       placeholder="Enter SOR No."<?= $selected !== null ? ' hidden' : '' ?>>
