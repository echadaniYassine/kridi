<?php

namespace App\Http\Requests;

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
        // tidy the text: no double spaces, no spaces around; the phone keeps only its digits
        $clean = fn ($value) => trim((string) preg_replace('/\s+/u', ' ', (string) $value));

        $this->merge([
            'first_name' => $clean($this->input('first_name')),
            'last_name' => $clean($this->input('last_name')),
            'address' => $clean($this->input('address')),
            'phone' => Phone::normalize($this->input('phone')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::rulesFor($this->user()->shop_id, $this->route('customer'));
    }

    /**
     * The same rules for the web form and for clients created offline (sync).
     *
     * @return array<string, mixed>
     */
    public static function rulesFor(int $shopId, mixed $ignore = null): array
    {
        return [
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'phone' => [
                'required',
                'regex:/^\d{8,15}$/',
                // the same phone can't be used twice in one shop (deleted customers don't count)
                Rule::unique('customers', 'phone')
                    ->where('shop_id', $shopId)
                    ->whereNull('deleted_at')
                    ->ignore($ignore),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'whatsapp_consent' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'first_name' => __('prénom'),
            'last_name' => __('nom de famille'),
            'phone' => __('téléphone'),
            'address' => __('adresse'),
            'note' => __('note'),
        ];
    }

    /**
     * Fields for the model. Consent keeps its first date while it stays ticked.
     *
     * @return array<string, mixed>
     */
    public function payload(?Customer $existing = null): array
    {
        $data = $this->safe()->only(['first_name', 'last_name', 'phone', 'address', 'note']);
        $data['address'] = $data['address'] ?: null;
        $data['whatsapp_consent_at'] = $this->boolean('whatsapp_consent')
            ? ($existing?->whatsapp_consent_at ?? now())
            : null;

        return $data;
    }
}
