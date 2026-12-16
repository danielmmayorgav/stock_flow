<?php

namespace App\Http\Requests;

use App\DTOs\InventoryMovementData;
use App\Enums\MovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryMovementRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'product_id' => 'required|exists:products,id',
            'type' => ['required', Rule::in(MovementType::manual())],
            'quantity' => 'required|integer|min:0',
            'date' => 'required|date',
            'unit_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:255',
            'register_expense' => 'nullable|boolean',
            'update_cost' => 'nullable|boolean',
        ];
    }

    public function toDto(): InventoryMovementData
    {
        return InventoryMovementData::fromArray($this->validated());
    }
}
