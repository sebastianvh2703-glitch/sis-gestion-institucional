<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class DataTableRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public static function commonRules(): array
    {
        return [
            'draw' => ['nullable', 'integer', 'min:0'],
            'start' => ['nullable', 'integer', 'min:0'],
            'length' => ['nullable', 'integer'],
            'search' => ['nullable', 'array'],
            'search.value' => ['nullable', 'string', 'max:255'],
            'order' => ['nullable', 'array', 'max:1'],
            'order.0' => ['nullable', 'array'],
            'order.0.column' => ['nullable', 'integer', 'min:0', 'max:20'],
            'order.0.dir' => ['nullable', 'string', 'in:asc,desc'],
        ];
    }
}
