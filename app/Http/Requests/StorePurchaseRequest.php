<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'reference'      => ['required', 'string', 'max:64', 'unique:purchases,reference'],
            'supplier_name'  => ['required', 'string', 'max:255'],
            'supplier_phone' => ['nullable', 'string', 'max:40'],
            // created_by is set server-side from the authenticated session.
            'invoice_date'   => ['nullable', 'date'],
            'subtotal'       => ['sometimes', 'numeric', 'min:0'],
            'total'          => ['required', 'numeric', 'min:0'],
            'amount_paid'    => ['sometimes', 'numeric', 'min:0'],
            // status is always 'received' when submitted via this request.
            'payment_status' => ['sometimes', 'string', 'in:pending,paid,partial'],
            // received_at is set server-side on finalize.
            'meta'           => ['sometimes', 'array'],

            'items'                   => ['required', 'array', 'min:1'],
            'items.*.product_id'      => ['required', 'integer', 'exists:products,id'],
            'items.*.unit'            => ['required', 'string', 'max:20'],
            'items.*.quantity'        => ['required', 'numeric', 'gt:0'],
            'items.*.base_quantity'   => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost'       => ['required', 'numeric', 'min:0'],
            'items.*.line_total'      => ['required', 'numeric', 'min:0'],
            'items.*.expiry_date'     => ['nullable', 'date'],
            'items.*.meta'            => ['sometimes', 'array'],
        ];
    }
}
