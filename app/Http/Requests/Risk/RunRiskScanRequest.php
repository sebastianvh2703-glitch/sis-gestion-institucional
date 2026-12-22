<?php

declare(strict_types=1);

namespace App\Http\Requests\Risk;

use App\Models\Institucion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RunRiskScanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $institution = $this->attributes->get('institution');
        return $institution instanceof Institucion && Gate::allows('risk.manage', $institution);
    }

    public function rules(): array { return []; }
}
