<?php

namespace App\Http\Requests\User;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class StoreUpgradeRequestRequest extends ApiFormRequest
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
            'to_tier' => ['required', 'string', Rule::exists('tiers', 'name')->where('is_active', true)],
            'from_tier' => ['sometimes', 'string', Rule::exists('tiers', 'name')->where('is_active', true)],
        ];
    }
}
