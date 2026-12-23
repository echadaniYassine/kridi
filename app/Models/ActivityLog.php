<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of the shop's activity log. Rows are only ever added, never edited.
 */
class ActivityLog extends Model
{
    use BelongsToShop;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** "a ajouté un crédit de 214,00 DH à Nadia B." in the current language. */
    public function description(): string
    {
        $p = $this->properties ?? [];
        $customer = $p['customer'] ?? '';

        if ($this->subject_type === 'customer' && $this->action === 'unlocked') {
            return __('a débloqué le crédit de :name', ['name' => $customer]);
        }

        if ($this->subject_type === 'customer') {
            return match ($this->action) {
                'created' => __('a ajouté le client :name', ['name' => $customer]),
                'updated' => __('a modifié le client :name', ['name' => $customer]),
                default => __('a supprimé le client :name', ['name' => $customer]),
            };
        }

        $amount = Money::format($p['amount'] ?? 0).' '.__('DH');
        $type = ($p['type'] ?? 'credit') === 'payment' ? __('un paiement') : __('un crédit');

        return match ($this->action) {
            'created' => __('a ajouté :type de :amount à :name', ['type' => $type, 'amount' => $amount, 'name' => $customer]),
            'updated' => isset($p['old_amount']) && $p['old_amount'] !== ($p['amount'] ?? null)
                ? __('a modifié :type de :name : :old → :amount', [
                    'type' => $type, 'name' => $customer,
                    'old' => Money::format($p['old_amount']).' '.__('DH'), 'amount' => $amount,
                ])
                : __('a modifié :type de :amount (:name)', ['type' => $type, 'amount' => $amount, 'name' => $customer]),
            default => __('a supprimé :type de :amount (:name)', ['type' => $type, 'amount' => $amount, 'name' => $customer]),
        };
    }
}
