<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBudgetLimitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $wallet = $this->route('wallet');

        return $wallet !== null && ($this->user()?->can('manageBudget', $wallet) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $wallet = $this->route('wallet');

        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(function ($query) use ($wallet) {
                    $query->where('wallet_id', $wallet?->id)
                        ->where('type', 'expense');
                }),
            ],
            'month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'limit_amount' => ['required', 'numeric', 'min:1', 'max:999999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.exists' => 'Anggaran hanya dapat diatur untuk kategori pengeluaran milik dompet ini.',
            'month.regex' => 'Format bulan harus YYYY-MM.',
            'limit_amount.min' => 'Batas anggaran harus lebih besar dari 0.',
        ];
    }
}
