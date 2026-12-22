<?php

declare(strict_types=1);

namespace App\Http\Resources\Evaluation;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceRosterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'fecha' => $this->resource['fecha'],
            'section' => $this->resource['section'],
            'assignment' => $this->resource['assignment'],
            'students' => $this->resource['students'],
        ];
    }
}
