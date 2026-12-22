<?php

declare(strict_types=1);

namespace App\Http\Resources\Institutional;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PersonalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo_empleado' => $this->codigo_empleado,
            'cargo' => $this->cargo,
            'especialidad_pedagogica' => $this->especialidad_pedagogica,
            'tipo_contrato' => $this->tipo_contrato,
            'fecha_ingreso' => $this->fecha_ingreso?->toDateString(),
            'fecha_cese' => $this->fecha_cese?->toDateString(),
            'numero_colegiatura' => $this->numero_colegiatura,
            'estado_laboral' => $this->estado_laboral,
            'ficha_medica_json' => $this->ficha_medica_json,
            'sede' => $this->whenLoaded('sede', fn (): array => [
                'id' => $this->sede->id,
                'nombre' => $this->sede->nombre,
                'es_principal' => $this->sede->es_principal,
            ]),
            'user' => $this->whenLoaded('user', fn (): array => [
                'id' => $this->user->id,
                'tipo_documento' => $this->user->tipo_documento,
                'numero_documento' => $this->user->numero_documento,
                'nombres' => $this->user->nombres,
                'apellido_paterno' => $this->user->apellido_paterno,
                'apellido_materno' => $this->user->apellido_materno,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'telefono_movil' => $this->user->telefono_movil,
                'estado' => $this->user->estado,
                'role' => $this->user->roles->first()?->only(['id', 'name']),
            ]),
            'capacitaciones' => PersonalCapacitacionResource::collection($this->whenLoaded('capacitaciones')),
        ];
    }
}
