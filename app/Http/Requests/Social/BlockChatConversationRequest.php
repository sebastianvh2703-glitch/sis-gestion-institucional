<?php

declare(strict_types=1);

namespace App\Http\Requests\Social;

use Illuminate\Support\Facades\Gate;

class BlockChatConversationRequest extends SocialRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->institution() !== null
            && Gate::allows('social.blockChat', $this->institution());
    }

    public function rules(): array { return []; }
}
