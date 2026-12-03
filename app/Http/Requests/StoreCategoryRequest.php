<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $wallet = $this->route('wallet');

        return $wallet !== null && ($this->user()?->can('manageCategories', $wallet) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $wallet = $this->route('wallet');

        return [
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('categories', 'name')->where(function ($query) use ($wallet) {
                    return $query->where('wallet_id', $wallet?->id)
                        ->where('type', $this->input('type'));
                }),
            ],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'icon' => ['nullable', 'string', Rule::in(['salary', 'gift', 'food', 'transport', 'bills', 'shopping', 'health', 'entertainment', 'education', 'tag'])],
        ];
    }
}
