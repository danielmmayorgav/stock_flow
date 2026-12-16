<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Apertura de caja y arqueo. `counted_cash` es obligatorio solo al cerrar. */
class CashRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'counted_cash' => [$this->isClosing() ? 'required' : 'nullable', 'numeric', 'min:0'],
            'opening_cash' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function isClosing(): bool
    {
        return $this->routeIs('cash.close');
    }

    public function countedCash(): float
    {
        return (float) $this->validated()['counted_cash'];
    }

    public function openingCash(): ?float
    {
        $v = $this->validated()['opening_cash'] ?? null;

        return $v === null ? null : (float) $v;
    }

    public function notes(): ?string
    {
        return $this->validated()['notes'] ?? null;
    }
}
