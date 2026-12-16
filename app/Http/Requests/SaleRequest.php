<?php

namespace App\Http\Requests;

use App\DTOs\SaleData;
use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;

class SaleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'date' => 'required|date',
            'payment_method' => ['required', PaymentMethod::rule()],
            'customer_name' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'nullable|numeric|min:0',
        ];
    }

    public function toDto(): SaleData
    {
        return SaleData::fromArray($this->validated());
    }
}
