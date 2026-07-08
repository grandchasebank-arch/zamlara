<?php

namespace App\Http\Requests;

use App\Support\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class ApiFormRequest extends FormRequest
{
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::error(
                error: 'The given data was invalid.',
                code: 'VALIDATION_ERROR',
                status: 422,
                data: ['fields' => $validator->errors()->toArray()],
            ),
        );
    }
}
