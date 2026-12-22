<?php

declare(strict_types=1);

namespace App\Http\Requests\Saas;

use Illuminate\Foundation\Http\FormRequest;

abstract class SaasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->es_superadmin;
    }
}
