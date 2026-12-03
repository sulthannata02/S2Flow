<?php

namespace App\Http\Requests;

use App\Models\Wallet;
use Illuminate\Foundation\Http\FormRequest;

class StoreTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! $this->user()) {
            return false;
        }

        if (! $this->filled('from_wallet_id')) {
            return true;
        }

        $fromWallet = Wallet::find($this->input('from_wallet_id'));
        if (! $fromWallet) {
            return true;
        }

        return $this->user()->can('transfer', $fromWallet);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from_wallet_id' => ['required', 'integer', 'exists:wallets,id'],
            'to_wallet_id' => ['required', 'integer', 'exists:wallets,id', 'different:from_wallet_id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'title' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'transaction_date' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from_wallet_id.required' => 'Dompet asal wajib dipilih.',
            'to_wallet_id.required' => 'Dompet tujuan wajib dipilih.',
            'to_wallet_id.different' => 'Dompet tujuan harus berbeda dengan dompet asal.',
            'amount.required' => 'Nominal transfer wajib diisi.',
            'amount.min' => 'Nominal transfer minimal 0.01.',
        ];
    }
}
