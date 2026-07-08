<?php

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReceiptRequest extends FormRequest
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
            'upgrade_request_id' => ['required', 'uuid', Rule::exists('upgrade_requests', 'id')],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpeg,jpg,png,webp'],
            'amount_claimed' => ['required', 'numeric', 'gt:0'],
            'member_note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
