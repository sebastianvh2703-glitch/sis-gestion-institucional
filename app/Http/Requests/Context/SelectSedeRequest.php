<?php

declare(strict_types=1);

namespace App\Http\Requests\Context;

use Illuminate\Foundation\Http\FormRequest;

class SelectSedeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['sede_id' => ['required', 'integer', 'min:1']];
    }
}
