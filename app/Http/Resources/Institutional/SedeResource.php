<?php

declare(strict_types=1);

namespace App\Http\Resources\Institutional;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SedeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo_local' => $this->codigo_local,
            'nombre' => $this->nombre,
            'direccion' => $this->direccion,
            'ubigeo' => $this->ubigeo,
            'telefono' => $this->telefono,
            'serie_boleta' => $this->serie_boleta,
            'serie_factura' => $this->serie_factura,
            'serie_nota_credito_boleta' => $this->serie_nota_credito_boleta,
            'serie_nota_credito_factura' => $this->serie_nota_credito_factura,
            'es_principal' => $this->es_principal,
            'activo' => $this->activo,
            'personal_count' => $this->whenCounted('personal'),
            'institucion' => $this->whenLoaded('institucion', fn (): array => [
                'nombre_comercial' => $this->institucion->nombre_comercial,
            ]),
        ];
    }
}
