<?php
declare(strict_types=1);

// VAT rates by country (ISO 3166-1 alpha-2).
// Standard rates as of 2026. Adjust as legislation changes.
// Rate 0.00 means: apply no VAT at the product level.
// US tax is jurisdiction-specific and handled separately at checkout.
return [
    'de' => 0.19,   // Germany: 19%
    'at' => 0.20,   // Austria: 20%
    'fr' => 0.20,   // France: 20%
    'ch' => 0.081,  // Switzerland: 8.1%
    'gb' => 0.20,   // United Kingdom: 20%
    'us' => 0.00,   // United States: varies by state — show net only
];
