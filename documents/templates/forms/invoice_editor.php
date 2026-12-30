<?php
/** A4 invoice editor: the form is the document. */
$errors = $errors ?? [];
$c = $doc->customer;
$copy = $doc->copy_to;
$igst = $doc->tax_type === Document::TAX_IGST;
$err = static function (string $key) use ($errors): string { return isset($errors[$key]) ? ' invoice-field-error' : ''; };
$orgPayload = [];
foreach ($organizations as $id => $profile) {
    $orgPayload[(string) $id] = [
        'name' => $profile['name'], 'address' => $profile['address'], 'phone' => $profile['phone'],
        'email' => $profile['email'], 'gstin' => $profile['gstin'], 'state' => $profile['state'],
        'state_code' => $profile['state_code'], 'vendor_code' => $profile['vendor_code'],
        'number' => $profile['slug'] === $org['slug'] ? $doc->number : '',
        'terms' => implode("\n", $profile['invoice_terms']),
        'declaration' => $profile['invoice_declaration'],
        'stamp' => $profile['stamp'], 'signatory' => $profile['signatory'],
        'bank_name' => $profile['bank']['bank_name'], 'bank_branch' => $profile['bank']['branch'],
        'bank_account' => $profile['bank']['account_no'], 'bank_ifsc' => $profile['bank']['ifsc'],
        'accent' => $profile['theme']['accent'],
    ];
}
?>
<div class="invoice-editor-shell">
    <div class="invoice-editor-toolbar">
        <div>
            <a href="index.php" class="invoice-back">Dashboard</a>
            <strong>Invoice editor</strong>
            <span>PO No., SOR No., Round Off and company seal are optional.</span>
        </div>
        <div class="invoice-toolbar-actions">
            <label for="organizationSwitcher">Organization</label>
            <select id="organizationSwitcher" required class="form-select form-select-sm" aria-label="Issuing organization">
                <?php foreach ($organizations as $id => $profile): ?>
                    <option value="<?= (int) $id ?>"<?= $profile['slug'] === $org['slug'] ? ' selected' : '' ?>><?= e($profile['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" form="documentForm" name="action" value="preview" formtarget="_blank" class="btn btn-outline-accent btn-sm">Preview PDF</button>
            <button type="submit" form="documentForm" name="action" value="download" class="btn btn-accent btn-sm" id="downloadBtn">Generate PDF</button>
        </div>
    </div>

    <?php if ($errors): ?>
        <div class="invoice-error-summary" role="alert"><strong>Please correct these fields:</strong> <?= e(implode(' ', array_values($errors))) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e($formAction) ?>" id="documentForm" class="invoice-paper-form" novalidate
      data-max-items="<?= Document::MAX_ITEMS ?>" data-max-terms="<?= Document::MAX_TERMS ?>" data-max-line-paise="<?= Document::MAX_LINE_PAISE ?>"
          data-currency="<?= e($settings['currency_symbol']) ?>" data-default-gst="<?= e((string) $settings['default_gst_rate']) ?>"
          data-default-unit="<?= e($settings['default_unit']) ?>" data-organizations='<?= e(json_encode($orgPayload, JSON_UNESCAPED_SLASHES)) ?>'>
        <article class="invoice-paper" aria-label="Editable A4 invoice">
            <div class="invoice-title-select">
                <select required name="invoice_title" id="invoice_title" aria-label="Invoice type">
                    <option value="INVOICE"<?= $doc->invoice_title === 'INVOICE' ? ' selected' : '' ?>>INVOICE</option>
                    <option value="PROFORMA INVOICE"<?= $doc->invoice_title === 'PROFORMA INVOICE' ? ' selected' : '' ?>>PROFORMA INVOICE</option>
                </select>
            </div>

            <section class="invoice-top-grid">
                <div class="invoice-org-block">
                    <?php foreach ($organizations as $id => $profile): ?>
                        <div class="invoice-org-brand" data-brand="<?= (int) $id ?>"<?= $profile['slug'] === $org['slug'] ? '' : ' hidden' ?>>
                            <?php if (!empty($profile['invoice_wordmark'])): ?>
                                <?php foreach ($profile['invoice_wordmark'] as $i => $path): ?>
                                    <img src="<?= e($path) ?>" alt="<?= $i === 0 ? e($profile['name']) : '' ?>">
                                <?php endforeach; ?>
                            <?php else: ?>
                                <img src="<?= e($profile['logo']) ?>" alt="">
                                <div class="invoice-org-name"><?= e($profile['name']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <div id="editorOrgAddress"><?= e($org['address']) ?></div>
                    <div class="invoice-org-meta">
                        <span id="editorOrgContact"><b>Phone no.</b> <?= e($org['phone']) ?>, <b>email:</b> <?= e($org['email']) ?></span>
                        <label class="invoice-vendor"><b>BPCL Vendor Code</b>
                            <input required id="editorVendorCode" name="vendor_code" maxlength="30" value="<?= e($doc->vendor_code) ?>" placeholder="Enter code">
                        </label>
                        <span id="editorOrgState"><b>State:</b> <?= e($org['state']) ?>, <b>Code:</b> <?= e($org['state_code']) ?></span>
                        <span id="editorOrgGstin"><b>GSTIN:</b> <?= e($org['gstin']) ?></span>
                    </div>
                </div>
                <div class="invoice-number-block">
                    <label>Invoice No. *<input class="<?= $err('number') ?>" name="number" id="number" autocomplete="off" value="<?= e($doc->number) ?>" required maxlength="40"></label>
                    <div class="invoice-date">
                        <label for="date">Invoice Date</label>
                        <div class="invoice-date-controls">
                            <input class="<?= $err('date') ?>" name="date" id="date" value="<?= e($doc->invoiceDateLabel()) ?>"
                                   placeholder="DD-MM-YYYY" pattern="[0-9]{2}-[0-9]{2}-[0-9]{4}" maxlength="10" required>
                            <input type="date" id="invoiceCalendar" aria-label="Select invoice date" tabindex="-1" class="visually-hidden">
                            <button type="button" id="openInvoiceCalendar" aria-label="Open invoice calendar" hidden>
                                <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" aria-hidden="true">
                                    <rect x="1.5" y="3" width="13" height="12" rx="1"/><path d="M5 1v4m6-4v4M2 7h12"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <label>PO No. (optional)<input name="po_number" id="po_number" value="<?= e($doc->po_number) ?>" maxlength="60"></label>
                </div>
            </section>

            <section class="invoice-party-grid">
                <div class="invoice-party-box">
                    <h2>Bill To</h2>
                    <input name="customer[name]" id="customer_name" maxlength="120" value="<?= e($c['name']) ?>" required aria-label="Customer name">
                    <textarea required name="customer[address]" maxlength="500" id="customer_address" rows="3" aria-label="Billing address"><?= e($c['address']) ?></textarea>
                </div>
                <div class="invoice-party-box">
                    <h2>Copy To</h2>
                    <input required name="copy_to[attention]" maxlength="120" value="<?= e($copy['attention']) ?>" aria-label="Copy to attention">
                    <input required name="copy_to[name]" maxlength="120" value="<?= e($copy['name']) ?>" aria-label="Copy to company">
                    <textarea required name="copy_to[address]" maxlength="500" rows="2" aria-label="Copy to address"><?= e($copy['address']) ?></textarea>
                </div>
                <div class="invoice-tax-party">
                    <label>Place of supply:<input required name="customer[place_of_supply]" maxlength="120" id="customer_place_of_supply" value="<?= e($c['place_of_supply']) ?>"></label>
                    <label>BPCL GSTIN:<input required name="customer[gstin]" id="customer_gstin" pattern="[0-9]{2}[A-Za-z0-9]{13}" value="<?= e($c['gstin']) ?>" maxlength="15"></label>
                    <label>BPCL PAN:<input required name="customer[pan]" value="<?= e($c['pan']) ?>" maxlength="10"></label>
                    <input type="hidden" name="customer[state_code]" value="<?= e($c['state_code']) ?>">
                </div>
            </section>

            <section class="invoice-subject-grid">
                <strong>Subject</strong>
                <label><span>work -</span><input class="<?= $err('subject') ?>" name="subject" autocapitalize="off" maxlength="200" id="subject" value="<?= e($doc->subject) ?>" required placeholder="Description of work"></label>
                <label><span>at -</span><input required name="work_for" autocapitalize="off" maxlength="160" value="<?= e($doc->work_for) ?>" placeholder="Location / site"></label>
            </section>

            <section class="invoice-items-section">
                <div class="invoice-table-scroll">
                    <table class="invoice-items-table" id="itemsTable">
                        <thead><tr><th>HSN/SAC No.</th><th>SOR No.</th><th>Item Description</th><th>Rate</th><th>Unit</th><th>Quantity</th><th>Taxable Amount</th><th aria-label="Remove"></th></tr></thead>
                        <tbody id="itemsBody">
                            <?php foreach ($doc->items as $i => $item): ?>
                                <?= render_template('forms/_invoice_item_row', ['item' => $item, 'settings' => $settings, 'index' => $i]) ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <button type="button" class="invoice-add-item" id="addRowBtn">+ Add Item Row (max <?= Document::MAX_ITEMS ?>)</button>
            </section>

            <section class="invoice-tax-mode">
                <label>Tax calculation<select required id="tax_type" name="tax_type"><option value="cgst_sgst"<?= !$igst ? ' selected' : '' ?>>CGST + SGST</option><option value="igst"<?= $igst ? ' selected' : '' ?>>IGST</option></select></label>
                <span>GST is selected per item and split automatically.</span>
            </section>

            <section class="invoice-summary-grid">
                <div class="invoice-tax-summary">
                    <table><thead><tr><th>HSN/SAC.</th><th>Taxable Value</th><th class="tax-split">CGST</th><th class="tax-split">SGST</th><th class="tax-igst d-none">IGST</th></tr></thead>
                    <tbody id="hsnSummaryBody"><tr><td>—</td><td id="sumSubtotal">0.00</td><td class="tax-split" id="sumCgst">0.00</td><td class="tax-split" id="sumSgst">0.00</td><td class="tax-igst d-none" id="sumIgst">0.00</td></tr></tbody></table>
                </div>
                <div class="invoice-bank-box">
                    <h3>Bank Details</h3>
                    <dl><dt>Bank Name:</dt><dd id="editorBankName"><?= e($org['bank']['bank_name']) ?></dd><dt>Branch Name:</dt><dd id="editorBankBranch"><?= e($org['bank']['branch']) ?></dd><dt>Account no.:</dt><dd id="editorBankAccount"><?= e($org['bank']['account_no']) ?></dd><dt>IFSC Code:</dt><dd id="editorBankIfsc"><?= e($org['bank']['ifsc']) ?></dd></dl>
                </div>
                <div class="invoice-totals-box">
                    <dl>
                        <dt>Total Taxable Amount</dt><dd id="invoiceSubtotal">0.00</dd>
                        <dt>Total Tax Amount</dt><dd id="invoiceTaxTotal">0.00</dd>
                        <dt>
                            <label class="invoice-round-off">
                                <input type="checkbox" id="applyRoundOff" name="apply_round_off" value="1"<?= $doc->apply_round_off ? ' checked' : '' ?>>
                                Round Off
                            </label>
                        </dt>
                        <dd id="sumRound">0.0</dd>
                        <dt class="final">Final Amount</dt><dd class="final" id="sumPayable" aria-live="polite">₹ 0.00</dd>
                    </dl>
                </div>
            </section>

            <section class="invoice-footer-grid">
                <div class="invoice-footer-text">
                    <small class="form-text" id="termsLimit">Terms (up to <?= Document::MAX_TERMS ?>, one per line)</small>
                    <div class="invoice-terms-editor">
                        <div id="invoiceTermNumbers" aria-hidden="true"></div>
                        <textarea required name="terms" id="terms" aria-describedby="termsLimit" rows="1" aria-label="Numbered terms, one per line"><?= e(implode("\n", $doc->terms)) ?></textarea>
                    </div>
                    <textarea required name="declaration" id="declaration" rows="2" aria-label="Declaration" placeholder="Declaration"><?= e($doc->declaration) ?></textarea>
                    <strong>THANK YOU FOR YOUR BUSINESS!</strong>
                </div>
                <div class="invoice-signature-preview">
                    <input type="checkbox" name="include_seal" id="includeSeal" value="1"<?= $doc->include_seal ? ' checked' : '' ?>>
                    <label for="includeSeal">Include company seal</label>
                    <img id="editorOrgStamp" src="<?= e($org['stamp']) ?>" alt="Organization stamp">
                    <span id="editorOrgSignatory"><?= e($org['signatory']) ?></span>
                </div>
            </section>
        </article>
    </form>
</div>

<template id="itemRowTemplate"><?= render_template('forms/_invoice_item_row', ['item' => Document::blankItem($settings), 'settings' => $settings, 'index' => 0]) ?></template>
