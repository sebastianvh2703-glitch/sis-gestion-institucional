<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InstitutionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'razon_social' => $this->razon_social,
            'nombre_comercial' => $this->nombre_comercial,
            'codigo_modular_general' => $this->codigo_modular_general,
            'direccion_fiscal' => $this->direccion_fiscal,
            'telefono' => $this->telefono,
            'email_contacto' => $this->email_contacto,
            'logo_url' => $this->logo_path ? asset('storage/'.$this->logo_path) : null,
            'configuracion' => $this->configuracion_json ?? [],
        ];
    }
}
