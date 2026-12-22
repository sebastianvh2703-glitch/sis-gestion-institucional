<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class InstitutionalRuleViolation extends RuntimeException
{
    /** @param array<string, mixed> $data */
    public function __construct(
        string $message,
        public readonly string $title = 'No se pudo completar la operación',
        public readonly int $status = 422,
        public readonly array $data = [],
    ) {
        parent::__construct($message);
    }
}
