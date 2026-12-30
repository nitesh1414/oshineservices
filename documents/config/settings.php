<?php
/**
 * Application settings for the document generator.
 *
 * Nothing is persisted by the application: documents are generated on the fly
 * and streamed to the browser as PDF files. The only server-side state is the
 * PHP session flag that remembers a successful admin sign-in.
 */
return [

    'app_name'   => 'Oshin Services · Document Generator',
    'site_url'   => '../index.html',      // link back to the main website

    'session_name' => 'osdocs',

    // Document defaults
    'currency_symbol'  => '₹',
    'currency_name'    => 'Rupees',
    'default_gst_rate' => 18,
    'default_unit'     => 'Nos',
    'gst_rates'        => [0, 5, 12, 18, 28],
    'units'            => ['Nos', 'M2', 'FT2', 'EA', 'LS', 'Kg', 'Ltr', 'Lot'],
    'sor_options'      => require __DIR__ . '/sor.php',
    'quotation_validity_days' => 30,

    // PDF layout
    'paper'            => 'A4',
    'invoice_title'    => 'INVOICE',
    'default_invoice_title' => 'INVOICE',
    'quotation_title'  => 'QUOTATION',
    'min_item_rows'    => 7,    // blank rows padded into the items table so short documents keep the layout

    /*
     * Default customer shown in the Invoice form (editable per document).
     */
    'invoice_customer' => [
        'name'            => 'Bharat Petroleum Corporation Limited',
        'attention'       => 'The Territory Manager (RS)',
        'address'         => "Business Process Excellence Centre (BPEC), 8th Floor, BPCL Office Complex,\nPlot No. 6, Sector-2, Behind Cidco Garden, Kharghar, Navi Mumbai - 410210",
        'gstin'           => '27AAACB2902M1ZT',
        'pan'             => 'AAACB2902M',
        'place_of_supply' => 'Nagpur, Maharashtra',
        'state_code'      => '27',
    ],

    'invoice_copy_to' => [
        'attention' => 'The Territory Manager (RS)',
        'name'      => 'Bharat Petroleum Co. Ltd.',
        'address'   => "Civil Lines, Nagpur, Maharashtra - 440017",
    ],

    /*
     * Default addressee shown in the Quotation form (editable per document).
     */
    'quotation_customer' => [
        'name'            => 'M/s Bharat Petroleum Corporation Ltd.',
        'attention'       => '',
        'address'         => "Nagpur Divisional Office, Civil Lines,\nNagpur - 440001",
        'gstin'           => '27AAACB2902M1ZT',
        'place_of_supply' => 'Nagpur, Maharashtra',
        'state_code'      => '27',
    ],
];
