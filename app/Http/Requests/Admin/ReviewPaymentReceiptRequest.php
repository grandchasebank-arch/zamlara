<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentReceiptStatus;
use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class ReviewPaymentReceiptRequest extends ApiFormRequest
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
            'status' => ['required', Rule::in([
                PaymentReceiptStatus::Accepted->value,
                PaymentReceiptStatus::Rejected->value,
            ])],
            'admin_note' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
