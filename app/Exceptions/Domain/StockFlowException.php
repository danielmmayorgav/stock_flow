<?php

namespace App\Exceptions\Domain;

use DomainException;
use Illuminate\Http\JsonResponse;

/**
 * Raíz de las reglas de negocio violadas. Laravel llama a render() automáticamente,
 * por lo que todas las subclases responden 422 con el mismo formato que la validación.
 */
abstract class StockFlowException extends DomainException
{
    /** Campo al que se asocia el error en la respuesta. */
    protected string $field = 'general';

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'errors' => [$this->field => [$this->getMessage()]],
        ], 422);
    }
}
