<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $wallet = $this->route('wallet');

        return $wallet !== null && ($this->user()?->can('recordTransaction', $wallet) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $wallet = $this->route('wallet');

        return [
            'type' => ['required', Rule::in(['income', 'expense'])],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(function ($query) use ($wallet) {
                    $query->where('wallet_id', $wallet?->id)
                        ->where('type', $this->input('type'));
                }),
            ],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'title' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'transaction_date' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Tipe transaksi wajib dipilih.',
            'type.in' => 'Tipe transaksi harus pemasukan atau pengeluaran.',
            'category_id.required' => 'Kategori transaksi wajib dipilih.',
            'category_id.exists' => 'Kategori tidak valid atau tidak sesuai dengan tipe transaksi dan dompet ini.',
            'amount.required' => 'Nominal transaksi wajib diisi.',
            'amount.numeric' => 'Nominal transaksi harus berupa angka.',
            'amount.min' => 'Nominal transaksi minimal 0.01.',
            'title.required' => 'Judul transaksi wajib diisi.',
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
        ];
    }
}
