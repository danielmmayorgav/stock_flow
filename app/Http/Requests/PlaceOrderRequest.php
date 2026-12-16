<?php

namespace App\Http\Requests;

use App\DTOs\OrderData;
use App\Enums\DeliveryType;
use Illuminate\Foundation\Http\FormRequest;

class PlaceOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'customer_name' => 'required|string|max:120',
            'customer_phone' => 'required|string|max:30',
            'delivery_type' => ['required', DeliveryType::rule()],
            'address' => 'required_if:delivery_type,' . DeliveryType::HOME . '|nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:999',
        ];
    }

    public function messages(): array
    {
        return ['address.required_if' => 'La dirección es obligatoria para entregas a domicilio.'];
    }

    public function toDto(): OrderData
    {
        return OrderData::fromArray($this->validated());
    }
}
