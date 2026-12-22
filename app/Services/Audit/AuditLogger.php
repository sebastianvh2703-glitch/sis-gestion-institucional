<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\AuditoriaSistema;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class AuditLogger
{
    /** @param array<string, mixed>|null $before
     * @param array<string, mixed>|null $after
     */
    public function log(
        ?int $institutionId,
        ?int $userId,
        string $action,
        string $table,
        int $recordId,
        ?array $before = null,
        ?array $after = null,
    ): AuditoriaSistema {
        /** @var Request|null $request */
        $request = app()->bound('request') ? app('request') : null;

        return AuditoriaSistema::query()->create([
            'institucion_id' => $institutionId,
            'user_id' => $userId,
            'accion' => Str::limit($action, 100, ''),
            'tabla_afectada' => Str::limit($table, 80, ''),
            'registro_id' => max(0, $recordId),
            'valores_anteriores_json' => $this->redact($before),
            'valores_nuevos_json' => $this->redact($after),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() === null ? null : Str::limit($request->userAgent(), 255, ''),
        ]);
    }

    /** @param array<string, mixed>|null $values
     * @return array<string, mixed>|null
     */
    private function redact(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        foreach ($values as $key => $value) {
            if (preg_match('/password|token|secret|credential/i', (string) $key) === 1) {
                $values[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $values[$key] = $this->redact($value);
            }
        }

        return $values;
    }
}
