<?php

namespace App\Http\Requests\User;

use App\Http\Requests\ApiFormRequest;

class StoreEventBookingRequest extends ApiFormRequest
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
            'event_name' => ['required', 'string', 'max:255'],
            'event_date' => ['required', 'date', 'after_or_equal:today'],
            'includes_guest_pass' => ['sometimes', 'boolean'],
        ];
    }
}
