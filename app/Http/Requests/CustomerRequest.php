<?php

namespace App\Http\Requests;

use App\Enums\PaymentTerm;
use App\Models\Customer;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership is checked by CustomerPolicy in the controller
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'phone' => Phone::normalize($this->input('phone')),
            // "2 000,50" -> "2000.50"; empty means no limit
            'credit_limit' => ($limit = str_replace([' ', "\u{00A0}", "\u{202F}"], '', (string) $this->input('credit_limit'))) === ''
                ? null : str_replace(',', '.', $limit),
            'payment_term' => $this->input('payment_term') ?: null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => [
                'nullable',
                'regex:/^\d{8,15}$/',
                // the same phone can't be used twice in one shop (deleted customers don't count)
                Rule::unique('customers', 'phone')
                    ->where('shop_id', $this->user()->shop_id)
                    ->whereNull('deleted_at')
                    ->ignore($this->route('customer')),
            ],
            'note' => ['nullable', 'string', 'max:500'],
            'payment_term' => ['nullable', Rule::enum(PaymentTerm::class)],
            'credit_limit' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'whatsapp_consent' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('nom'),
            'phone' => __('téléphone'),
            'note' => __('note'),
            'payment_term' => __('délai de paiement'),
            'credit_limit' => __('plafond de crédit'),
        ];
    }

    /**
     * Fields for the model. Consent keeps its first date while it stays ticked.
     *
     * @return array<string, mixed>
     */
    public function payload(?Customer $existing = null): array
    {
        $data = $this->safe()->only(['name', 'phone', 'note', 'payment_term', 'credit_limit']);
        $data['whatsapp_consent_at'] = $this->boolean('whatsapp_consent')
            ? ($existing?->whatsapp_consent_at ?? now())
            : null;

        return $data;
    }
}
