<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function success(
        mixed $data = null,
        string $message = '',
        array $meta = [],
        int $status = 200
    ): JsonResponse {
        $payload = [
            'success' => true,
            'data' => $data,
            'message' => $message,
        ];

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    public static function error(
        string $message,
        array $errors = [],
        string $code = 'ERROR',
        int $status = 400
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
            'code' => $code,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    public static function validation(array $errors, string $message = 'Validation failed.'): JsonResponse
    {
        return self::error($message, $errors, 'VALIDATION_ERROR', 422);
    }

    public static function forbidden(string $message = 'You do not have access to this resource.'): JsonResponse
    {
        return self::error($message, [], 'FORBIDDEN', 403);
    }
}
