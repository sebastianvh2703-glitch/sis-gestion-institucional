<?php

declare(strict_types=1);

namespace App\Http\Resources\Treasury;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TreasuryDebtorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'matricula_id' => (int) $this->resource['matricula_id'],
            'student' => $this->resource['student'],
            'guardians' => $this->resource['guardians'],
            'accounts' => $this->resource['accounts'],
        ];
    }
}
