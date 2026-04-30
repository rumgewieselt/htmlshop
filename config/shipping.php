<?php
declare(strict_types=1);

// Shipping options by country.
// Each entry: id, label (i18n key), net price in the country's currency,
// and estimated_days (shown to customer via i18n string).
// Free shipping triggers when 'free_over' threshold is met (gross total).
return [
    'de' => [
        'free_over' => 50.00,
        'methods'   => [
            ['id' => 'standard', 'label' => 'shipping.standard',  'net' => 3.90,  'days' => '3–5'],
            ['id' => 'express',  'label' => 'shipping.express',   'net' => 8.90,  'days' => '1–2'],
        ],
    ],
    'at' => [
        'free_over' => 50.00,
        'methods'   => [
            ['id' => 'standard', 'label' => 'shipping.standard',  'net' => 4.90,  'days' => '3–5'],
            ['id' => 'express',  'label' => 'shipping.express',   'net' => 9.90,  'days' => '2–3'],
        ],
    ],
    'fr' => [
        'free_over' => 60.00,
        'methods'   => [
            ['id' => 'standard', 'label' => 'shipping.standard',  'net' => 4.90,  'days' => '4–6'],
            ['id' => 'express',  'label' => 'shipping.express',   'net' => 10.90, 'days' => '2–3'],
        ],
    ],
    'ch' => [
        'free_over' => 60.00,
        'methods'   => [
            ['id' => 'standard', 'label' => 'shipping.standard',  'net' => 6.90,  'days' => '3–5'],
            ['id' => 'express',  'label' => 'shipping.express',   'net' => 14.90, 'days' => '2–3'],
        ],
    ],
    'gb' => [
        'free_over' => 50.00,
        'methods'   => [
            ['id' => 'standard', 'label' => 'shipping.standard',  'net' => 3.90,  'days' => '4–6'],
            ['id' => 'express',  'label' => 'shipping.express',   'net' => 8.90,  'days' => '2–3'],
        ],
    ],
    'us' => [
        'free_over' => 75.00,
        'methods'   => [
            ['id' => 'standard', 'label' => 'shipping.standard',  'net' => 12.90, 'days' => '7–12'],
            ['id' => 'express',  'label' => 'shipping.express',   'net' => 24.90, 'days' => '3–5'],
        ],
    ],
];
