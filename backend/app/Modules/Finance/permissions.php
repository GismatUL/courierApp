<?php

use App\Shared\Support\Permissions;

// Finance module rows (spec §9.1).
return [
    'account' => ['label' => 'Hesablar', 'keys' => Permissions::crud('account') + ['account_heads_read' => 'Hesab başlıqları']],
    'income' => ['label' => 'Gəlir', 'keys' => Permissions::crud('income')],
    'expense' => ['label' => 'Xərc', 'keys' => Permissions::crud('expense')],
    'bank_transaction' => ['label' => 'Bank əməliyyatları', 'keys' => ['bank_transaction_read' => 'Oxumaq']],
    'cash_received' => ['label' => 'Kuryerdən alınan nağd', 'keys' => Permissions::crud('cash_received_from_delivery_man')],
    'invoice' => ['label' => 'Faktura', 'keys' => [
        'invoice_read' => 'Oxumaq', 'invoice_status_update' => 'Status dəyişmək',
        'paid_invoice_read' => 'Ödənilmiş fakturalar', 'invoice_generate_menually' => 'Əl ilə yaratmaq',
    ]],
];
