<?php

namespace App\Enums;

enum GuaranteeStatus: string
{
    case Pending = 'pending';       // kept in the drawer
    case Cashed = 'cashed';         // deposited and paid
    case Returned = 'returned';     // bounced (impayé)
    case GivenBack = 'given_back';  // handed back to the customer

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('En attente'),
            self::Cashed => __('Encaissé'),
            self::Returned => __('Impayé'),
            self::GivenBack => __('Rendu au client'),
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'text-debt',
            self::Cashed => 'text-pay',
            self::Returned => 'text-late',
            self::GivenBack => 'text-muted',
        };
    }
}
