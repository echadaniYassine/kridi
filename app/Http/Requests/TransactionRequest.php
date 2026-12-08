<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class TransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership is checked by policies in the controller
    }

    protected function prepareForValidation(): void
    {
        // "1 250,50" (French keyboard) -> "1250.50"
        $amount = str_replace([' ', "\u{00A0}", "\u{202F}"], '', (string) $this->input('amount'));

        $this->merge(['amount' => str_replace(',', '.', $amount)]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TransactionType::class)],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => __('type'),
            'amount' => __('montant'),
            'date' => __('date'),
            'note' => __('note'),
        ];
    }

    /**
     * Validated data ready for the model. The form only asks for a day:
     * today gets the current time, an older day keeps its old time (edit) or noon.
     *
     * @return array<string, mixed>
     */
    public function payload(?Transaction $existing = null): array
    {
        $data = $this->safe()->only(['type', 'amount', 'note']);
        $day = Carbon::createFromFormat('Y-m-d', $this->validated('date'));

        if ($existing && $existing->occurred_at->isSameDay($day)) {
            $data['occurred_at'] = $existing->occurred_at;
        } elseif ($day->isToday()) {
            $data['occurred_at'] = now();
        } else {
            $data['occurred_at'] = $day->setTime(12, 0);
        }

        return $data;
    }
}