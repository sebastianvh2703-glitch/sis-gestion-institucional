<?php

declare(strict_types=1);

namespace App\Http\Resources\Enrollment;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApoderadoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo_documento' => $this->tipo_documento,
            'numero_documento' => $this->numero_documento,
            'nombres' => $this->nombres,
            'apellido_paterno' => $this->apellido_paterno,
            'apellido_materno' => $this->apellido_materno,
            'nombre_completo' => trim($this->nombres.' '.$this->apellido_paterno.' '.$this->apellido_materno),
            'parentesco_principal' => $this->parentesco_principal,
            'ocupacion' => $this->ocupacion,
            'centro_trabajo' => $this->centro_trabajo,
            'telefono_principal' => $this->telefono_principal,
            'telefono_emergencia' => $this->telefono_emergencia,
            'email' => $this->email,
            'direccion' => $this->direccion,
        ];
    }
}
