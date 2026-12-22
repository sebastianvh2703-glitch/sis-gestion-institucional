<?php

declare(strict_types=1);

namespace App\Http\Requests\Treasury;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CollectPaymentRequest extends TreasuryManageRequest
{
    public function rules(): array
    {
        return [
            'matricula_id' => ['required', 'integer', 'exists:matriculas,id'],
            'apoderado_pagador_id' => ['nullable', 'integer', 'exists:apoderados,id'],
            'metodo_pago' => ['required', Rule::in(['efectivo', 'transferencia', 'recaudacion_bancaria', 'tarjeta_pos', 'billetera_digital_qr'])],
            'banco_origen' => ['nullable', Rule::in(['BCP', 'BBVA', 'INTERBANK', 'SCOTIABANK', 'BANBIF', 'OTRO'])],
            'numero_operacion_bancaria' => ['nullable', 'string', 'max:100'],
            'tipo_comprobante' => ['required', Rule::in(['boleta', 'factura'])],
            'cliente_tipo_doc' => ['required', 'string', 'max:3'],
            'cliente_num_doc' => ['required', 'string', 'max:20'],
            'cliente_nombre_razon' => ['required', 'string', 'max:180'],
            'cliente_direccion' => ['nullable', 'string', 'max:255'],
            'detalles' => ['required', 'array', 'min:1', 'max:20'],
            'detalles.*.cuenta_por_cobrar_id' => ['required', 'integer', 'distinct:strict', 'exists:cuentas_por_cobrar,id'],
            'detalles.*.monto_aplicado' => ['required', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('tipo_comprobante') === 'factura'
                && ($this->input('cliente_tipo_doc') !== 'RUC' || ! preg_match('/^\d{11}$/', (string) $this->input('cliente_num_doc')))) {
                $validator->errors()->add('cliente_num_doc', 'Para factura registra tipo de documento RUC y sus 11 dígitos.');
            }
            if ($this->input('tipo_comprobante') === 'boleta'
                && ! in_array($this->input('cliente_tipo_doc'), ['DNI', 'CE', 'PAS'], true)) {
                $validator->errors()->add('cliente_tipo_doc', 'La boleta admite DNI, CE o pasaporte.');
            }
            if (in_array($this->input('metodo_pago'), ['transferencia', 'recaudacion_bancaria'], true)
                && blank($this->input('numero_operacion_bancaria'))) {
                $validator->errors()->add('numero_operacion_bancaria', 'Registra el número de operación para este medio de pago.');
            }
        });
    }
}
