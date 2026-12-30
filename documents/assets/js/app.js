/* Oshin Services · Document Generator – form behaviour (no dependencies) */
(function () {
    'use strict';

    var form = document.getElementById('documentForm');
    if (!form) { return; }

    var body       = document.getElementById('itemsBody');
    var template   = document.getElementById('itemRowTemplate');
    var addBtn     = document.getElementById('addRowBtn');
    var taxType    = document.getElementById('tax_type');
    var applyRoundOff = document.getElementById('applyRoundOff');
    var itemCount  = document.getElementById('itemCount');
    var currency   = form.getAttribute('data-currency') || '₹';

    /* ---------- number helpers (Indian grouping) ---------- */
    var maxItems = Number(form.dataset.maxItems);
    var maxTerms = Number(form.dataset.maxTerms);
    var maxLinePaise = Number(form.dataset.maxLinePaise);

    // Match Document::scaled. Convert decimal input directly to integer units.
    function scaled(field, places) {
        var value = field.value.trim();
        var parts = value.split('.');
        var fraction = (parts[1] || '').replace(/0+$/, '');
        var digits = (parts[0] + fraction.padEnd(places, '0')).replace(/^0+/, '');
        var valid = /^(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)$/.test(value)
            && fraction.length <= places && digits.length <= 12;
        field.setCustomValidity(value && !valid ? 'Enter a non-negative number with up to ' + places + ' decimal places.' : '');
        return valid ? Number(digits) : 0;
    }

    function formatINR(paise) {
        var neg = paise < 0;
        paise = Math.abs(paise);
        var fraction = String(paise % 100).padStart(2, '0');
        var int = String(Math.floor(paise / 100));
        if (int.length > 3) {
            var last3 = int.slice(-3), rest = int.slice(0, -3);
            rest = rest.replace(/\B(?=(\d{2})+(?!\d))/g, ',');
            int = rest + ',' + last3;
        }
        return (neg ? '-' : '') + int + '.' + fraction;
    }

    /* ---------- rows ---------- */
    function rows() { return Array.prototype.slice.call(body.querySelectorAll('tr.item-row')); }

    function renumber() {
        rows().forEach(function (tr, i) {
            var no = tr.querySelector('.row-no');
            if (no) { no.textContent = String(i + 1); }
        });
        addBtn.disabled = rows().length >= maxItems;
        if (itemCount) { itemCount.textContent = String(rows().length); }
    }

    function addRow(focus) {
        if (rows().length >= maxItems) { return; }
        var fragment = template.content.cloneNode(true);
        var tr = fragment.querySelector('tr');
        body.appendChild(tr);
        renumber();
        autosize(tr.querySelector('.f-desc'));
        recalc();
        if (focus !== false) {
            var firstField = tr.querySelector('input, textarea, select');
            if (firstField) { firstField.focus(); tr.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
        }
        return tr;
    }

    function removeRow(tr) {
        if (rows().length <= 1) {
            // keep one row – just clear it
            tr.querySelector('.f-sor').selectedIndex = 0;
            tr.querySelector('.f-custom-sor').hidden = false;
            tr.querySelector('.f-unit').value = template.content.querySelector('.f-unit').value;
            tr.querySelectorAll('input, textarea').forEach(function (el) {
                if (el.classList.contains('f-qty')) { el.value = '1'; } else { el.value = ''; }
            });
        } else {
            tr.parentNode.removeChild(tr);
        }
        renumber();
        recalc();
    }

    /* ---------- calculation ---------- */
    function recalc() {
        var igst = taxType && taxType.value === 'igst';
        var subtotal = 0, tax = 0, hsnGroups = {};

        rows().forEach(function (tr) {
            var rateField = tr.querySelector('.f-rate');
            var qty = scaled(tr.querySelector('.f-qty'), 3);
            var rate = scaled(rateField, 2);
            var gst = scaled(tr.querySelector('.f-gst'), 2);
            var product = qty * rate;
            if (product > maxLinePaise * 1000) {
                rateField.setCustomValidity('Taxable amount exceeds the supported range.');
                product = 0;
            }
            var taxable = Math.floor((product + 500) / 1000);
            var gstAmount = Math.floor((taxable * gst + 5000) / 10000);
            var total = taxable + gstAmount;

            tr.querySelector('.c-taxable').textContent = formatINR(taxable);
            tr.querySelector('.c-gst').textContent     = formatINR(gstAmount);
            tr.querySelector('.c-total').textContent   = formatINR(total);

            subtotal += taxable;
            tax      += gstAmount;

            var hsnField = tr.querySelector('.f-hsn');
            var hsn = hsnField && hsnField.value.trim() ? hsnField.value.trim() : '—';
            var hsnKey = hsn + '|' + gst;
            if (!hsnGroups[hsnKey]) { hsnGroups[hsnKey] = { hsn: hsn, gst: gst / 100, taxable: 0, tax: 0 }; }
            hsnGroups[hsnKey].taxable += taxable;
            hsnGroups[hsnKey].tax += gstAmount;
        });

        var grand = subtotal + tax;
        // Quotations always round. Invoices round only when selected.
        var payable = !applyRoundOff || applyRoundOff.checked ? Math.floor((grand + 50) / 100) * 100 : grand;
        var roundOff = payable - grand;
        var cgst = Math.floor((tax + 1) / 2);
        var sgst = tax - cgst;

        setText('sumSubtotal', formatINR(subtotal));
        setText('sumCgst', formatINR(igst ? 0 : cgst));
        setText('sumSgst', formatINR(igst ? 0 : sgst));
        setText('sumIgst', formatINR(igst ? tax : 0));
        setText('sumTotal', formatINR(grand));
        setText('sumRound', applyRoundOff && !applyRoundOff.checked
            ? '0.0'
            : (roundOff > 0 ? '+' : (roundOff < 0 ? '-' : '')) + formatINR(Math.abs(roundOff)));
        setText('sumPayable', currency + ' ' + formatINR(payable));
        setText('invoiceSubtotal', currency + ' ' + formatINR(subtotal));
        setText('invoiceTaxTotal', currency + ' ' + formatINR(tax));

        document.querySelectorAll('.tax-split').forEach(function (el) { el.classList.toggle('d-none', igst); });
        document.querySelectorAll('.tax-igst').forEach(function (el) { el.classList.toggle('d-none', !igst); });
        renderHsnSummary(hsnGroups, igst);
    }

    function renderHsnSummary(groups, igst) {
        var target = document.getElementById('hsnSummaryBody');
        if (!target) { return; }
        var entries = Object.keys(groups).map(function (key) { return groups[key]; });
        if (!entries.length) { entries = [{ hsn: '—', gst: 0, taxable: 0, tax: 0 }]; }
        var carry = 1; // Alternate the extra paise, in first-seen HSN order.
        target.innerHTML = entries.map(function (group) {
            var half = Math.floor((group.tax + carry) / 2);
            carry = (group.tax + carry) % 2;
            return '<tr><td>' + escapeHtml(group.hsn) + '</td><td>' + formatINR(group.taxable) + '</td>' +
                '<td class="tax-split' + (igst ? ' d-none' : '') + '">' + formatINR(half) + ' <small>@ ' + formatRate(group.gst / 2) + '%</small></td>' +
                '<td class="tax-split' + (igst ? ' d-none' : '') + '">' + formatINR(group.tax - half) + ' <small>@ ' + formatRate(group.gst / 2) + '%</small></td>' +
                '<td class="tax-igst' + (!igst ? ' d-none' : '') + '">' + formatINR(group.tax) + ' <small>@ ' + formatRate(group.gst) + '%</small></td></tr>';
        }).join('');
    }

    function formatRate(value) { return String(value); }
    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function (char) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[char];
        });
    }

    function setText(id, text) {
        var el = document.getElementById(id);
        if (el) { el.textContent = text; }
    }

    /* ---------- description textarea autosize ---------- */
    function autosize(el) {
        if (!el) { return; }
        el.style.height = 'auto';
        el.style.height = Math.min(el.scrollHeight + 2, 160) + 'px';
    }

    /* ---------- events ---------- */
    addBtn.addEventListener('click', function () { addRow(true); });

    body.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-remove');
        if (btn) { removeRow(btn.closest('tr')); }
    });

    body.addEventListener('input', function (e) {
        if (e.target.classList.contains('f-desc')) { autosize(e.target); }
        if (e.target.classList.contains('f-hsn')) { e.target.value = e.target.value.replace(/\D/g, ''); }
        recalc();
    });
    body.addEventListener('change', function (e) {
        var select = e.target;
        if (select.matches('.f-sor')) {
            // One submitted field per row keeps blank and listed SORs aligned.
            var sor = select.closest('td').querySelector('.f-custom-sor');
            sor.hidden = select.value !== '';
            sor.value = select.value;
            if (!select.value) { recalc(); return; }
            // The two flex options submit the same number but have different descriptions.
            var option = select.selectedOptions[0].dataset;
            var row = select.closest('tr');
            var description = row.querySelector('.f-desc');
            description.value = option.description;
            row.querySelector('.f-unit').value = option.unit;
            row.querySelector('.f-rate').value = option.rate;
            if (select.value === 'Non SOR') {
                row.querySelector('.f-qty').value = '';
            }
            autosize(description);
            validateText(description);
        }
        recalc();
    });

    // Enter inside a row moves to the next field (never submits accidentally); on the last field it adds a row.
    body.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' || e.target.tagName === 'TEXTAREA' && e.shiftKey) { return; }
        if (e.target.matches('input, select, textarea')) {
            e.preventDefault();
            var tr = e.target.closest('tr');
            var fields = Array.prototype.slice.call(tr.querySelectorAll('input:not([hidden]), select, textarea'));
            var idx = fields.indexOf(e.target);
            if (idx >= 0 && idx < fields.length - 1) {
                fields[idx + 1].focus();
            } else if (tr === rows()[rows().length - 1]) {
                addRow(true);
            }
        }
    });

    if (taxType) { taxType.addEventListener('change', recalc); }
    if (applyRoundOff) { applyRoundOff.addEventListener('change', recalc); }

    var gstin = document.getElementById('customer_gstin');
    if (gstin) {
        gstin.addEventListener('input', function () { gstin.value = gstin.value.toUpperCase().replace(/\s+/g, ''); });
    }

    /* ---------- invoice-paper controls ---------- */
    var termNumbers = document.getElementById('invoiceTermNumbers');
    var terms = document.getElementById('terms');
    function numberInvoiceTerms() {
        // Mirror line wrapping so only non-empty terms get a number. The submitted text stays plain.
        var count = 0;
        termNumbers.textContent = '';
        terms.value.split('\n').forEach(function (line) {
            var row = document.createElement('div');
            row.textContent = line || ' ';
            if (line.trim()) { row.dataset.number = ++count + '.'; }
            termNumbers.appendChild(row);
        });
    }
    if (termNumbers) {
        terms.addEventListener('input', numberInvoiceTerms);
        numberInvoiceTerms();
    }

    var calendar = document.getElementById('invoiceCalendar');
    if (calendar && typeof calendar.showPicker === 'function') {
        var calendarButton = document.getElementById('openInvoiceCalendar');
        var dateField = document.getElementById('date');
        calendarButton.hidden = false;
        calendarButton.addEventListener('click', function () {
            calendar.value = dateField.value.split('-').reverse().join('-');
            calendar.showPicker();
        });
        calendar.addEventListener('change', function () {
            dateField.value = calendar.value.split('-').reverse().join('-');
            validateText(dateField);
        });
    }

    function validateText(field) {
        var message = field.required && !field.value.trim() ? 'This field is required.' : '';
        if (field.id === 'number' && form.classList.contains('invoice-paper-form') && field.value.trim().endsWith('/')) {
            message = 'Enter a complete invoice number.';
        }
        if (field === terms && terms.value.split('\n').filter(function (line) { return line.trim(); }).length > maxTerms) {
            message = 'Enter at most ' + maxTerms + ' non-empty terms.';
        }
        field.setCustomValidity(message);
    }
    form.addEventListener('input', function (event) {
        if (event.target.matches('textarea, input[type="text"], input:not([type])')) {
            validateText(event.target);
        }
    });

    var orgSwitcher = document.getElementById('organizationSwitcher');
    if (orgSwitcher) {
        var organizations = {};
        var currentOrg = orgSwitcher.value;
        var orgFields = ['vendor_code', 'number', 'terms', 'declaration'];
        try { organizations = JSON.parse(form.getAttribute('data-organizations') || '{}'); } catch (ignore) {}
        orgSwitcher.addEventListener('change', function () {
            var selected = organizations[orgSwitcher.value];
            if (!selected) { return; }
            // The Preview and Generate buttons are both named "action".
            var action = new URL(form.getAttribute('action'), document.baseURI);
            action.searchParams.set('id', orgSwitcher.value);
            form.setAttribute('action', action.href);
            document.body.style.setProperty('--org-accent', selected.accent);
            var chip = document.querySelector('.org-chip');
            if (chip) { chip.lastChild.textContent = selected.name; }
            document.title = document.title.replace(organizations[currentOrg].name, selected.name);
            form.querySelectorAll('[data-brand]').forEach(function (brand) {
                brand.hidden = brand.dataset.brand !== orgSwitcher.value;
            });
            setText('editorOrgAddress', selected.address);
            setText('editorOrgContact', 'Phone no. ' + selected.phone + ', email: ' + selected.email);
            orgFields.forEach(function (name) {
                var field = form.elements.namedItem(name);
                organizations[currentOrg][name] = field.value;
                field.value = selected[name];
            });
            numberInvoiceTerms();
            orgFields.forEach(function (name) { validateText(form.elements.namedItem(name)); });
            currentOrg = orgSwitcher.value;
            setText('editorOrgState', 'State: ' + selected.state + ', Code: ' + selected.state_code);
            setText('editorOrgGstin', 'GSTIN: ' + selected.gstin);
            setText('editorBankName', selected.bank_name);
            setText('editorBankBranch', selected.bank_branch);
            setText('editorBankAccount', selected.bank_account);
            setText('editorBankIfsc', selected.bank_ifsc);
            setText('editorOrgSignatory', selected.signatory);
            var stamp = document.getElementById('editorOrgStamp');
            if (stamp) { stamp.src = selected.stamp; stamp.alt = selected.name + ' stamp'; }
        });
    }

    /* ---------- submit ---------- */
    var submitting = false;
    form.addEventListener('submit', function (e) {
        recalc();
        form.querySelectorAll('textarea, input[type="text"], input:not([type])').forEach(validateText);
        if (rows().length > maxItems) {
            e.preventDefault();
            alert('Remove extra rows. A document can have at most ' + maxItems + ' items.');
            return;
        }
        var hasItem = rows().some(function (tr) { return tr.querySelector('.f-desc').value.trim() !== ''; });

        if (!form.checkValidity() || !hasItem) {
            e.preventDefault();
            e.stopPropagation();
            form.classList.add('was-validated');
            var firstInvalid = form.querySelector(':invalid');
            if (firstInvalid) {
                firstInvalid.reportValidity();
                firstInvalid.focus();
                firstInvalid.scrollIntoView({ block: 'center', behavior: 'smooth' });
            } else if (!hasItem) {
                alert('Please add at least one line item.');
            }
            return;
        }

        // Which button was used? (preview opens a new tab, download saves the file)
        var button = e.submitter || document.activeElement;
        var isPreview = button && button.value === 'preview';
        if (!isPreview) {
            if (submitting) { e.preventDefault(); return; }
            submitting = true;
            var dl = document.getElementById('downloadBtn');
            var original = dl.innerHTML;
            // Defer so the button's name/value is still part of the submitted form data.
            setTimeout(function () { dl.innerHTML = 'Generating PDF…'; dl.disabled = true; }, 0);
            setTimeout(function () { dl.innerHTML = original; dl.disabled = false; submitting = false; }, 4000);
        }
    });

    /* ---------- init ---------- */
    body.querySelectorAll('.f-desc').forEach(autosize);
    renumber();
    recalc();
})();
