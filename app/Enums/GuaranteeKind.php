<?php

namespace App\Enums;

enum GuaranteeKind: string
{
    case Cheque = 'cheque';
    case Lcn = 'lcn';       // lettre de change normalisée
    case Other = 'other';   // ID copy, signed paper...

    public function label(): string
    {
        return match ($this) {
            self::Cheque => __('Chèque'),
            self::Lcn => __('Effet (LCN)'),
            self::Other => __('Autre garantie'),
        };
    }
}
