<?php

namespace App\Enums;

/** Kinds of shops that sell on kridi in Morocco. Asked once, when the account is created. */
enum BusinessType: string
{
    case Grocery = 'grocery';
    case Produce = 'produce';
    case Butcher = 'butcher';
    case Bakery = 'bakery';
    case Hardware = 'hardware';
    case Aluminium = 'aluminium';
    case Building = 'building';
    case Pharmacy = 'pharmacy';
    case Parapharmacy = 'parapharmacy';
    case Wholesale = 'wholesale';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Grocery => __('Épicerie (hanout)'),
            self::Produce => __('Fruits et légumes'),
            self::Butcher => __('Boucherie'),
            self::Bakery => __('Boulangerie'),
            self::Hardware => __('Droguerie / quincaillerie'),
            self::Aluminium => __('Aluminium / menuiserie'),
            self::Building => __('Matériaux de construction'),
            self::Pharmacy => __('Pharmacie'),
            self::Parapharmacy => __('Parapharmacie'),
            self::Wholesale => __('Grossiste'),
            self::Other => __('Autre commerce'),
        };
    }
}
