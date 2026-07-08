<?php

namespace App\Http\Requests\User;

use App\Http\Requests\ApiFormRequest;

class StorePaymentReceiptRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpeg,jpg,png,webp'],
            'amount_claimed' => ['required', 'numeric', 'gt:0'],
            'member_note' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
