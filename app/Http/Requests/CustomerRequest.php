<?php

namespace App\Http\Requests;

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
        ];
    }
}