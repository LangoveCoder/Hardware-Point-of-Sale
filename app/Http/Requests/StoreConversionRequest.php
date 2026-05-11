<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreConversionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_code' => ['required', 'string', 'max:64'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'from_unit' => ['required', 'string', 'max:20'],
            'to_unit' => ['required', 'string', 'max:20', 'different:from_unit'],
        ];
    }
}
