<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;

/**
 * Format JSON seragam untuk seluruh API:
 * { "success": bool, "message": string, "data": mixed|null, "errors": object|null }
 */
class ApiResponse
{
    public static function success(mixed $data = null, string $message = 'OK', int $status = 200, array $meta = []): JsonResponse
    {
        $body = ['success' => true, 'message' => $message, 'data' => $data, 'errors' => null];
        if ($meta) {
            $body['meta'] = $meta;
        }

        return response()->json($body, $status);
    }

    public static function error(string $message, int $status = 400, mixed $errors = null, mixed $data = null): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message, 'data' => $data, 'errors' => $errors], $status);
    }

    /** Paginasi Laravel -> data + meta. */
    public static function paginated($paginator, callable|null $map = null, string $message = 'OK'): JsonResponse
    {
        $items = $map ? collect($paginator->items())->map($map)->values() : $paginator->items();

        return self::success($items, $message, 200, [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ]);
    }
}
