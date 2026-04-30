<?php
declare(strict_types=1);

// Bank account details for invoice / bank transfer payment.
// Override via .env — set BANK_NAME, BANK_IBAN, BANK_BIC there.
return [
    'name' => $_ENV['BANK_NAME'] ?? 'Example Bank',
    'iban' => $_ENV['BANK_IBAN'] ?? 'DE00 0000 0000 0000 0000 00',
    'bic'  => $_ENV['BANK_BIC']  ?? 'EXAMPLEXXX',
];
