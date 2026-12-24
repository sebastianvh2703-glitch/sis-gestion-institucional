<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

final class DataTableParameters
{
    private function __construct(
        public readonly int $draw,
        public readonly int $start,
        public readonly int $length,
        public readonly string $search,
        public readonly ?string $orderColumn,
        public readonly string $orderDirection,
    ) {}

    /** @param array<int, string> $orderColumns */
    public static function fromRequest(
        Request $request,
        array $orderColumns,
        string $defaultColumn,
        string $defaultDirection = 'asc',
    ): self {
        $draw = self::integer($request->input('draw'), 0, 2_147_483_647);
        $start = self::integer($request->input('start'), 0, 2_147_483_647);
        $requestedLength = filter_var($request->input('length'), FILTER_VALIDATE_INT);
        $length = $requestedLength === false ? 10 : min(100, max(5, $requestedLength));

        $search = $request->input('search.value', '');
        $search = is_string($search) ? strip_tags($search) : '';
        $search = trim((string) preg_replace('/[\x00-\x1F\x7F]/u', ' ', $search));

        $orderIndex = self::integer($request->input('order.0.column'), -1, count($orderColumns));
        $column = $orderColumns[$orderIndex] ?? $defaultColumn;
        $direction = strtolower((string) $request->input('order.0.dir', $defaultDirection));

        return new self(
            $draw,
            $start,
            $length,
            mb_substr($search, 0, 120),
            $column,
            in_array($direction, ['asc', 'desc'], true) ? $direction : $defaultDirection,
        );
    }

    public static function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }

    /** @param array<int, array<string, mixed>> $data
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:array<int,array<string,mixed>>}
     */
    public function response(int $recordsTotal, int $recordsFiltered, array $data): array
    {
        return [
            'draw' => $this->draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ];
    }

    private static function integer(mixed $value, int $minimum, int $maximum): int
    {
        if (! is_numeric($value)) {
            return $minimum;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);
        if ($integer === false) {
            return $minimum;
        }

        return min($maximum, max($minimum, $integer));
    }
}
