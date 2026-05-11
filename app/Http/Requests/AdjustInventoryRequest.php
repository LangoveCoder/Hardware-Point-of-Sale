<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AdjustInventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'product_id'    => ['required', 'integer', 'exists:products,id'],
            'delta_quantity' => ['required', 'numeric', 'not_in:0'],
            'movement_type' => ['sometimes', 'string', 'in:adjustment,damage,return'],
            'reason'        => ['required', 'string', 'max:255'],
        ];
    }
}
