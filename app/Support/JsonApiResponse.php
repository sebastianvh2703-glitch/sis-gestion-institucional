<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\JsonResponse;

final class JsonApiResponse
{
    public static function success(
        string $title,
        string $message,
        mixed $data = [],
        int $status = 200,
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'title' => $title,
            'message' => $message,
            'data' => $data,
        ], $status);
    }
}
