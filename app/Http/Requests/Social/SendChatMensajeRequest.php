<?php

declare(strict_types=1);

namespace App\Http\Requests\Social;

use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SendChatMensajeRequest extends SocialRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->institution() !== null
            && Gate::allows('social.viewChat', $this->institution());
    }

    public function rules(): array
    {
        return [
            'tipo_mensaje' => ['sometimes', Rule::in(['texto'])],
            'contenido' => ['required', 'string', 'min:1', 'max:4000'],
        ];
    }
}
