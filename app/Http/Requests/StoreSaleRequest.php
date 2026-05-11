<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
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
            'reference'      => ['required', 'string', 'max:64', 'unique:sales,reference'],
            // cashier_id is set server-side from the authenticated session — not accepted from client.
            'customer_id'    => ['nullable', 'integer', 'exists:customers,id'],
            'customer_name'  => ['nullable', 'string', 'max:255'],
            'subtotal' => ['sometimes', 'numeric', 'min:0'],
            'discount_total' => ['sometimes', 'numeric', 'min:0'],
            'tax_total' => ['sometimes', 'numeric', 'min:0'],
            'total' => ['required', 'numeric', 'min:0'],
            'amount_paid' => ['sometimes', 'numeric', 'min:0'],
            'change_due' => ['sometimes', 'numeric', 'min:0'],
            'payment_method' => ['sometimes', 'string', 'in:cash,credit'],
            // status is always set server-side to 'posted' — not accepted from client.
            'synced' => ['sometimes', 'boolean'],
            'sold_at' => ['nullable', 'date'],
            'meta' => ['sometimes', 'array'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.bundle_id' => ['nullable', 'integer', 'exists:bundles,id'],
            'items.*.line_type' => ['sometimes', 'string', 'in:product,bundle,component'],
            'items.*.description' => ['required_with:items', 'string', 'max:255'],
            'items.*.unit' => ['required_with:items', 'string', 'max:20'],
            'items.*.calculated_quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required_with:items', 'numeric', 'min:0'],
            'items.*.original_unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['sometimes', 'numeric', 'min:0'],
            'items.*.tax_amount' => ['sometimes', 'numeric', 'min:0'],
            'items.*.line_total' => ['required_with:items', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
            'items.*.meta' => ['sometimes', 'array'],
        ];
    }
}
