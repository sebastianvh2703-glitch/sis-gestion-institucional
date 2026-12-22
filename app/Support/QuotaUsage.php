<?php

declare(strict_types=1);

namespace App\Support;

final class QuotaUsage
{
    public static function percentage(int $used, ?int $limit): ?float
    {
        if ($limit === null) {
            return null;
        }

        if ($limit <= 0) {
            return $used > 0 ? 100.0 : 0.0;
        }

        return min(100.0, max(0, $used) / $limit * 100);
    }

    public static function label(?float $percentage): ?string
    {
        if ($percentage === null) {
            return null;
        }

        $percentage = min(100.0, max(0.0, $percentage));

        if ($percentage === 0.0) {
            return '0%';
        }

        if ($percentage < 1.0) {
            return '< 1%';
        }

        return rtrim(rtrim(number_format($percentage, 1, '.', ''), '0'), '.').'%';
    }

    public static function barWidth(?float $percentage): ?float
    {
        if ($percentage === null) {
            return null;
        }

        $percentage = min(100.0, max(0.0, $percentage));

        return $percentage > 0.0 ? max(1.25, $percentage) : 0.0;
    }
}
