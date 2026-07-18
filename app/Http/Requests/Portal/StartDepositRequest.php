<?php

namespace App\Http\Requests\Portal;

use App\Enums\DepositMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartDepositRequest extends FormRequest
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
        $allowed = array_map(
            fn (DepositMethod $method) => $method->value,
            DepositMethod::selectable(),
        );

        return [
            'method' => ['required', 'string', Rule::in($allowed)],
            'amount' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
