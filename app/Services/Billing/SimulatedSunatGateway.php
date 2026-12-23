<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Contracts\Billing\BillingTransmissionResult;
use App\Contracts\Billing\ElectronicBillingGateway;
use App\Models\ComprobanteElectronico;
use App\Models\PagoDetalle;
use Illuminate\Support\Facades\Date;
use JsonException;

final class SimulatedSunatGateway implements ElectronicBillingGateway
{
    public function emitVoucher(ComprobanteElectronico $voucher): BillingTransmissionResult
    {
        return $this->accepted($this->payload($voucher));
    }

    public function emitCreditNote(ComprobanteElectronico $creditNote): BillingTransmissionResult
    {
        return $this->accepted($this->payload($creditNote));
    }

    /** @throws JsonException */
    private function accepted(array $payload): BillingTransmissionResult
    {
        $canonical = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return new BillingTransmissionResult(
            'aceptado',
            hash('sha256', $canonical),
            '0',
            'Comprobante recibido por el simulador SUNAT.',
            $payload,
        );
    }

    /** @return array<string, mixed> */
    private function payload(ComprobanteElectronico $voucher): array
    {
        $voucher->loadMissing([
            'pago.sede.institucion',
            'pago.detalles.cuenta.concepto',
            'referencia',
        ]);
        $institution = $voucher->pago?->sede?->institucion;
        $items = $voucher->pago?->detalles?->map(fn (PagoDetalle $detail): array => [
            'descripcion' => $detail->cuenta?->descripcion_cuota ?? 'Servicio educativo',
            'codigo_producto' => $detail->cuenta?->concepto?->codigo_producto_sunat,
            'tipo_afectacion_igv' => $detail->cuenta?->concepto?->tipo_afectacion_igv ?? '20',
            'cantidad' => '1',
            'importe' => $detail->monto_aplicado,
        ])->values()->all() ?? [];
        $payload = [
            'formato' => 'UBL-2.1/SUNAT',
            'tipo_comprobante' => $voucher->tipo_comprobante,
            'emisor' => [
                'ruc' => $institution?->ruc,
                'razon_social' => $institution?->razon_social,
                'nombre_comercial' => $institution?->nombre_comercial,
                'direccion' => $institution?->direccion_fiscal,
            ],
            'receptor' => [
                'tipo_documento' => $voucher->cliente_tipo_doc,
                'numero_documento' => $voucher->cliente_num_doc,
                'nombre_razon_social' => $voucher->cliente_nombre_razon,
                'direccion' => $voucher->cliente_direccion,
            ],
            'identificacion' => [
                'serie' => $voucher->serie,
                'correlativo' => str_pad((string) $voucher->correlativo, 8, '0', STR_PAD_LEFT),
                'fecha_emision' => $voucher->created_at?->toDateString() ?? Date::today()->toDateString(),
            ],
            'detalle' => $items,
            'totales' => [
                'op_gravada' => $voucher->op_gravada,
                'op_exonerada' => $voucher->op_exonerada,
                'igv' => $voucher->igv,
                'total' => $voucher->total,
            ],
        ];

        if ($voucher->tipo_comprobante === 'nota_credito') {
            $payload['referencia'] = [
                'tipo_comprobante' => $voucher->referencia?->tipo_comprobante,
                'serie' => $voucher->referencia?->serie,
                'correlativo' => $voucher->referencia
                    ? str_pad((string) $voucher->referencia->correlativo, 8, '0', STR_PAD_LEFT)
                    : null,
                'motivo_codigo' => $voucher->motivo_nota_credito_codigo,
                'motivo_descripcion' => $voucher->motivo_nota_credito_descripcion,
            ];
        }

        return $payload;
    }
}
