<?php

namespace App\Enums;

/** What an owner can allow a cashier to do. The owner can always do everything. */
enum Permission: string
{
    case AddCredit = 'add_credit';
    case TakePayment = 'take_payment';
    case EditDelete = 'edit_delete';
    case ViewReports = 'view_reports';

    public function label(): string
    {
        return match ($this) {
            self::AddCredit => __('Ajouter un crédit'),
            self::TakePayment => __('Encaisser un paiement'),
            self::EditDelete => __('Modifier ou supprimer'),
            self::ViewReports => __('Voir les rapports'),
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::AddCredit => __('Avec le nom du caissier sur la ligne'),
            self::TakePayment => __('Visible par le propriétaire dans le journal'),
            self::EditDelete => __('Recommandé : propriétaire seulement'),
            self::ViewReports => __('Totaux, retards, encaissements'),
        };
    }

    /**
     * Ticked checkboxes -> every permission with true or false.
     *
     * @param  array<int, string>  $ticked
     * @return array<string, bool>
     */
    public static function fromForm(array $ticked): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $p) => [$p->value => in_array($p->value, $ticked, true)])->all();
    }

    /** A new cashier can sell on credit, take money and see the charts; editing stays with the owner. */
    public static function cashierDefaults(): array
    {
        return [
            self::AddCredit->value => true,
            self::TakePayment->value => true,
            self::EditDelete->value => false,
            self::ViewReports->value => true,
        ];
    }
}
