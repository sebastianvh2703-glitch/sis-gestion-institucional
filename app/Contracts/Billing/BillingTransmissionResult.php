<?php

declare(strict_types=1);

namespace App\Contracts\Billing;

final readonly class BillingTransmissionResult
{
    /** @param array<string, mixed> $payload */
    public function __construct(
        public string $estadoSunat,
        public ?string $hashCpe,
        public ?string $codigoRespuesta,
        public string $mensajeRespuesta,
        public array $payload,
    ) {}
}
