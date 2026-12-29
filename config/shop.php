<?php

return [

    'currency' => env('SHOP_CURRENCY', 'EGP'),

    /*
    | Interim flat shipping charged at checkout (EGP). The Printlet quote replaces this in the
    | integration phase.
    */
    'flat_shipping' => (float) env('SHOP_FLAT_SHIPPING', 0),

    /*
    | Delivery cities offered at checkout. Printlet city ids are mapped from shipping-method rates
    | in the integration phase; until then these are plain local keys.
    */
    'cities' => [
        'city_cairo' => 'Cairo',
        'city_giza' => 'Giza',
        'city_alexandria' => 'Alexandria',
        'city_qalyubia' => 'Qalyubia',
        'city_dakahlia' => 'Dakahlia',
        'city_red_sea' => 'Red Sea',
        'city_beheira' => 'Beheira',
        'city_fayoum' => 'Fayoum',
        'city_gharbia' => 'Gharbia',
        'city_ismailia' => 'Ismailia',
        'city_monufia' => 'Monufia',
        'city_minya' => 'Minya',
        'city_qena' => 'Qena',
        'city_new_valley' => 'New Valley',
        'city_north_sinai' => 'North Sinai',
        'city_port_said' => 'Port Said',
        'city_sharqia' => 'Sharqia',
        'city_south_sinai' => 'South Sinai',
        'city_suez' => 'Suez',
        'city_luxor' => 'Luxor',
        'city_aswan' => 'Aswan',
        'city_assiut' => 'Assiut',
        'city_beni_suef' => 'Beni Suef',
        'city_damietta' => 'Damietta',
        'city_kafr_el_sheikh' => 'Kafr El Sheikh',
        'city_matrouh' => 'Matrouh',
        'city_sohag' => 'Sohag',
    ],

    /*
    | Referral attribution and tier perks. A `?ref=<code>` link remembers the referring artist for
    | `cookie_days`; orders placed in that window are credited to them. An artist's tier is the highest
    | one whose threshold their delivered referred orders in the last `tier_window_days` meet, and it
    | moves `waive` (0–1) of the platform percentage cut on their own sales to their artist profit.
    | Retail prices never change. Placeholder numbers: set the real ones before launch.
    */
    'referrals' => [
        'cookie_days' => 30,
        'tier_window_days' => 90,
        'tiers' => [
            ['delivered_orders' => 10, 'waive' => 0.5],
            ['delivered_orders' => 25, 'waive' => 1.0],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Discount codes
    |--------------------------------------------------------------------------
    |
    | Limits on the codes artists create for their own designs (paid for out of their profit).
    |
    */

    'discounts' => [
        'artist_max_active_codes' => (int) env('SHOP_ARTIST_MAX_DISCOUNT_CODES', 5),
        'artist_max_percent' => (float) env('SHOP_ARTIST_MAX_DISCOUNT_PERCENT', 50),
    ],

    /*
    | "Questions? WhatsApp us": a plain wa.me chat link shown on every page when a number is set. Separate
    | from the Meta Cloud API (WHATSAPP_*) used for COD verification codes.
    */
    'whatsapp_contact' => env('SHOP_WHATSAPP_CONTACT'),
    'whatsapp_contact_message' => env('SHOP_WHATSAPP_CONTACT_MESSAGE', 'Hi Quirka, I have a question.'),

    // Where new "Contact us" messages are announced by email. Blank: they only show in the back office.
    'support_email' => env('SHOP_SUPPORT_EMAIL'),

];
