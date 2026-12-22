<?php

declare(strict_types=1);

namespace App\Http\Requests\Notifications;

use Illuminate\Foundation\Http\FormRequest;

class PushUnsubscribeRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        return ['endpoint' => ['required', 'string', 'max:2048', 'url', 'starts_with:https://']];
    }
}
