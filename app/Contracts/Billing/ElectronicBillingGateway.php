<?php

declare(strict_types=1);

namespace App\Contracts\Billing;

use App\Models\ComprobanteElectronico;

interface ElectronicBillingGateway
{
    public function emitVoucher(ComprobanteElectronico $voucher): BillingTransmissionResult;

    public function emitCreditNote(ComprobanteElectronico $creditNote): BillingTransmissionResult;
}
