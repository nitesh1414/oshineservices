<?php $blue = '#15548b'; $red = '#d71920'; ?>
@page { margin: 22pt 28pt 32pt 20mm; }
body { margin: 0; color: <?= $blue ?>; font-family: DejaVu Sans, sans-serif; font-size: 7.6pt; line-height: 1.15; }
table { width: 100%; border-collapse: collapse; }
.frame { border: .7pt solid #222; }
.joined { border-top: 0; }
.gap, .invoice-items { margin-top: 6pt; }

.invoice-title { margin-bottom: 6pt; color: <?= $red ?>; font-size: 15pt; font-weight: bold; text-align: center; }
.top td { vertical-align: top; }
.top .org { padding: 6pt 10pt 4pt; font-weight: bold; }
.org-brand img { height: 28pt; margin-right: 4pt; vertical-align: middle; }
.org-brand span { color: #ef7e22; font-size: 18pt; vertical-align: middle; }
.address { margin: 4pt 0; }
.org-meta td { width: 50%; padding: 2pt 0; vertical-align: middle; word-wrap: break-word; }
.org-meta em { color: <?= $red ?>; font-style: normal; }
.top .doc-meta, .parties th:nth-child(3) { width: 26%; }
.top .doc-meta { padding: 0; }
.top .doc-meta, .parties th:last-child, .parties .tax-party { border-left: .7pt solid #222; }
.doc-meta div { padding: 4pt 7pt; border-bottom: .6pt solid #7598c0; text-align: right; font-weight: bold; }
.doc-meta div:last-child { border: 0; }
.doc-meta b { display: block; margin-top: 1pt; font-size: 8.4pt; }
.invoice-number { white-space: nowrap; }
.doc-meta .invoice-number.long { font-size: 6.8pt; }

.parties th { padding: 4pt 9pt; border-right: .6pt solid #222; border-bottom: .6pt solid #222; text-align: left; }
.parties th:nth-child(1) { width: 39%; }
.parties th:nth-child(2) { width: 35%; }
.parties td { padding: 6pt 9pt; border-right: .6pt solid #7598c0; vertical-align: top; font-size: 7.4pt; font-weight: bold; }
.parties td:last-child { border-right: 0; text-align: center; vertical-align: middle; }
.parties strong { display: block; margin-bottom: 4pt; font-size: 8.4pt; }

.subject th { width: 12%; border-right: .6pt solid #7598c0; }
.subject td { padding: 5pt 6pt; border-bottom: .6pt solid #7598c0; color: <?= $red ?>; font-size: 9pt; font-weight: bold; text-align: left; }
.subject tr:last-child td { border-bottom: 0; }
.subject .label { width: 10%; }

.invoice-items { border: .7pt solid #222; }
.items thead { display: table-header-group; }
.items th { padding: 5pt 3pt; border-right: .6pt solid #222; border-bottom: .6pt solid #222; font-weight: normal; }
.items th:nth-child(1) { width: 12%; }
.items th:nth-child(2) { width: 9%; }
.items th:nth-child(3) { width: 32%; }
.items th:nth-child(4) { width: 12%; }
.items th:nth-child(5) { width: 10%; }
.items th:nth-child(6) { width: 10%; }
.items th:nth-child(7) { width: 15%; border-right: 0; }
.items td { padding: 4pt; text-align: center; font-weight: bold; vertical-align: top; }
.items .desc { text-align: left; }
.items tr { page-break-inside: avoid; }

.invoice-bottom { page-break-inside: avoid; line-height: 1.05; }
.hsn th, .hsn td { padding: 2pt 3pt; border: .6pt solid #7598c0; text-align: center; font-weight: bold; }
.hsn thead tr:first-child th:first-child { width: 12%; }
.hsn thead tr:first-child th:nth-child(2) { width: 38%; }
.hsn .total td:first-child { font-size: 6.5pt; }
.summary td { padding: 0; vertical-align: top; }
.summary .bank { width: 50%; border-right: .6pt solid #7598c0; }
.bank h3 { margin: 0; padding: 3pt; border-bottom: .6pt solid #7598c0; text-align: center; font-size: 8pt; }
.bank table { margin: 2pt 0; }
.bank th, .bank td { padding: 1.5pt 7pt; }
.bank th { width: 52%; text-align: right; }
.bank td { text-align: left; font-weight: bold; }
.summary .totals { vertical-align: bottom; }
.totals table th, .totals table td { padding: 3.8pt 8pt; border-bottom: .6pt solid #7598c0; text-align: right; }
.totals table th { width: 50%; border-right: .6pt solid #7598c0; }
.totals table td { font-weight: bold; }
.totals tr:last-child th, .totals tr:last-child td { border-bottom: 0; }
.totals .final { font-size: 9pt; }

.footer-block { margin-top: 5pt; }
.footer-block td { vertical-align: bottom; }
.terms { width: 75%; padding: 0 28pt 0 0; font-weight: bold; }
.terms div { margin-bottom: 2pt; }
.terms .declaration { margin-top: 5pt; }
.terms strong { display: block; margin-top: 6pt; font-size: 11pt; }
.sign { width: 25%; text-align: center; font-weight: bold; }
.sign .seal { height: 70pt; }
.sign img { height: 70pt; width: auto; }
.sign .seal + div { border-top: .6pt solid #7598c0; padding-top: 2pt; }

<?php if ($compact): ?>
/* Leave more space for item descriptions and separate HSN/SAC groups. */
body { line-height: 1.03; }
.gap, .invoice-items, .footer-block { margin-top: 3pt; }
.items td, .hsn th, .hsn td { padding: 2pt 4pt; }
.terms div { margin-bottom: 1pt; }
<?php endif; ?>
