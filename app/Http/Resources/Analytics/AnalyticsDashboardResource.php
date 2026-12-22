<?php

declare(strict_types=1);

namespace App\Http\Resources\Analytics;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin array<string, mixed> */
class AnalyticsDashboardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'filters' => [
                'sede_id' => $this->resource['filters']['site_id'],
                'anio_escolar_id' => $this->resource['filters']['year_id'],
                'anio' => $this->resource['filters']['year'],
                'periodo_id' => $this->resource['filters']['period_id'],
                'nivel_id' => $this->resource['filters']['level_id'],
            ],
            'plan' => $this->resource['plan'],
            'academic' => $this->resource['academic'],
            'attendance' => $this->resource['attendance'],
            'finance' => $this->resource['finance'],
            'commitment' => $this->resource['commitment'],
        ];
    }
}
