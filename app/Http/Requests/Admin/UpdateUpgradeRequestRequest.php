<?php

namespace App\Http\Requests\Admin;

use App\Enums\UpgradeRequestStatus;
use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateUpgradeRequestRequest extends ApiFormRequest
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
            'status' => ['sometimes', new Enum(UpgradeRequestStatus::class)],
            'admin_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
