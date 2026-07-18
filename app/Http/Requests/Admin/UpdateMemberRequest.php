<?php

namespace App\Http\Requests\Admin;

use App\Enums\MemberStatus;
use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateMemberRequest extends ApiFormRequest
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
            // Staff access is controlled via the admins table (email bridge), not members.role.
            'status' => ['sometimes', new Enum(MemberStatus::class)],
            'tier' => ['sometimes', 'string', Rule::exists('tiers', 'name')],
        ];
    }
}
