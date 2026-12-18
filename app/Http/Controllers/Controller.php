<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

abstract class Controller
{
    /**
     * Respons AJAX seragam: { success, message, data, errors[, meta] } (ENGINEERING.md §4).
     *
     * @param  array<string, mixed>  $meta
     */
    protected function success(string $message, mixed $data = null, int $status = 200, array $meta = []): JsonResponse
    {
        $body = ['success' => true, 'message' => $message, 'data' => $data, 'errors' => (object) []];

        if ($meta !== []) {
            $body['meta'] = $meta;
        }

        return response()->json($body, $status);
    }
}
