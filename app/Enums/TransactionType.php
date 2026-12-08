<?php

namespace App\Enums;

enum TransactionType: string
{
    case Credit = 'credit';   // the customer took goods: the debt goes up
    case Payment = 'payment'; // the customer paid: the debt goes down

    public function label(): string
    {
        return match ($this) {
            self::Credit => __('Crédit'),
            self::Payment => __('Paiement'),
        };
    }

    public function sign(): string
    {
        return $this === self::Credit ? '+' : '−';
    }
}