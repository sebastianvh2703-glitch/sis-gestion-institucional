<?php

declare(strict_types=1);

namespace App\Http\Requests\Context;

use Illuminate\Foundation\Http\FormRequest;

class SelectAnioEscolarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['anio_escolar_id' => ['required', 'integer', 'min:1']];
    }
}
