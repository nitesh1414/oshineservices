# Invoice & Quotation Generator

PHP application that produces GST tax invoices and quotations as PDF files for
two organizations:

| id | Organization        | Theme  |
|----|---------------------|--------|
| 1  | Friends Enterprises | blue   |
| 2  | Oshin Services      | orange |

The generated document is rendered on the server and **downloaded straight to
the user's computer**. Nothing is written to a database or to disk – the
application keeps no record of the documents that were created.

## Requirements

* Use a supported 64-bit PHP 8.x release with mbstring, dom, iconv and gd.
* Set max_input_vars to at least 1000 for 100-row documents.
* Use HTTPS and deny web access to config, includes, templates, storage and
  vendor. Enable the included Apache .htaccess rules or configure equivalent
  restrictions in your server.
* No database.

The PDF engine (dompdf) ships in `vendor/`; no `composer install` is needed.

## Deploying

Deploy the site entry point, css, js, fonts, img and the documents application
from a clean release. Include the bundled vendor tree and .htaccess files.
Exclude Git metadata, local Test exports, tests, editor files and runtime caches.
Give PHP write access to documents/storage for temporary files and font caches.

Before release, run `php tests/documents.php` from the repository root.
Run `composer audit --locked` and `composer check-platform-reqs` from documents.
Test both organizations and PDF actions over HTTPS on staging.

## Document rules

For invoices and proformas, enter the full invoice number from your register.
The field starts blank and is required. The app does not reserve numbers.
The PO number is optional and is omitted from the PDF when blank. Entries allow 100 rows
and 15 non-empty terms. Quantities allow three decimal places and rupee
rates allow two. Each taxable line is limited to ₹9,000,000,000.

The browser and PHP round each taxable line and its GST to the nearest paise,
with half paise rounded up. CGST gets the first extra paise, then SGST gets
the next across HSN/rate groups in entry order. Invoice and proforma totals
keep paise by default. Select **Round Off** to round the final amount to the
nearest rupee and show the adjustment on the PDF. Quotations always round
to the nearest rupee.

## Signing in and the admin password

The **Admin** button on the website opens the sign-in popup. The password is
verified on the server (`documents/login.php`), not in the browser.

The admin password changes automatically at midnight on the first day of
each month in India (Asia/Kolkata). Sign in again with the new password
after the month changes. Both sign-in forms use the same server-side check
and progressively delay failed attempts.

The password cannot be changed from the dashboard. PHP no longer needs
write access to `documents/config/settings.php`.

## Editing organization details

All names, addresses, GSTIN/PAN, bank accounts, colours, quotation prefixes and
default terms live in `documents/config/organizations.php`. Global options such
as GST rates, units, quotation validity and document titles are in
`documents/config/settings.php`.

## Folder layout

```
documents/
├── index.php              dashboard / sign-in
├── login.php              sign-in handler for the website popup
├── logout.php
├── password.php           redirects old bookmarks to the dashboard
├── create_invoice.php     invoice form + PDF   (?id=1|2)
├── create_quote.php       quotation form + PDF (?id=1|2)
├── assets/                UI stylesheet and JavaScript
├── config/                organizations.php, settings.php
├── includes/              bootstrap, helpers, Document model, PDF streaming, controller
├── templates/
│   ├── layout/            page shell
│   ├── pages/             dashboard, login
│   ├── forms/             document entry form
│   └── pdf/               invoice / quotation PDF templates
├── images/                logos and stamps used in the PDFs
├── storage/               runtime cache (ignored by git)
└── vendor/                dompdf and its dependencies
```

## How a document is produced

1. `create_invoice.php?id=N` / `create_quote.php?id=N` show the entry form
   (pre-filled with the organization defaults and the default customer).
2. Line totals, GST split (CGST/SGST or IGST), round-off and the payable amount
   are computed live in the browser and **re-computed on the server** when the
   form is submitted.
3. The server validates the input, renders the HTML template with dompdf and
   returns the PDF with `Content-Disposition: attachment`, so the browser saves
   it as `<Organization>-<Invoice|Quotation>-<number>.pdf`. *Preview PDF*
   opens the same document inline in a new tab instead.
