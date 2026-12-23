<?php

declare(strict_types=1);

namespace App\Http\Requests\Audit;

use App\Http\Requests\DataTableRequest;

class AuditTableRequest extends AuditIndexRequest
{
    public function rules(): array
    {
        return parent::rules() + DataTableRequest::commonRules();
    }
}
