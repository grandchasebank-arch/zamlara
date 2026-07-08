<?php

namespace App\Http\Requests\User;

use App\Http\Requests\ApiFormRequest;

class MarkNotificationReadRequest extends ApiFormRequest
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
            'read' => ['sometimes', 'boolean'],
        ];
    }
}
