<?php

declare(strict_types=1);

namespace App\Http\Requests\Social;

use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class CreateChatConversationRequest extends SocialRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->institution() !== null
            && Gate::allows('social.viewChat', $this->institution());
    }

    public function rules(): array
    {
        $institution = $this->institution();

        return [
            'recipient_user_id' => [
                'required', 'integer', Rule::exists('users', 'id')->where('institucion_id', $institution?->id)->where('estado', 'activo')->whereNull('deleted_at'),
            ],
            'estudiante_referencia_id' => [
                'nullable', 'integer', Rule::exists('estudiantes', 'id')->where('institucion_id', $institution?->id)->whereNull('deleted_at'),
            ],
        ];
    }
}
