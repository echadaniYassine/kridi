<?php

namespace App\Enums;

enum BusinessType: string
{
    case Grocery = 'grocery';
    case Pharmacy = 'pharmacy';
    case Hardware = 'hardware';
    case Wholesale = 'wholesale';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Grocery => __('Épicerie'),
            self::Pharmacy => __('Pharmacie'),
            self::Hardware => __('Quincaillerie'),
            self::Wholesale => __('Grossiste'),
            self::Other => __('Autre commerce'),
        };
    }
}
