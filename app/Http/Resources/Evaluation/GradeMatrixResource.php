<?php

declare(strict_types=1);

namespace App\Http\Resources\Evaluation;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradeMatrixResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'assignment' => $this->resource['assignment'],
            'period' => $this->resource['period'],
            'level' => $this->resource['level'],
            'scale' => $this->resource['scale'],
            'criteria' => $this->resource['criteria'],
            'competencies' => $this->resource['competencies'],
            'students' => $this->resource['students'],
            'read_only' => $this->resource['read_only'],
            'read_only_reason' => $this->resource['read_only_reason'],
            'extemporaneous_allowed' => $this->resource['extemporaneous_allowed'],
        ];
    }
}
