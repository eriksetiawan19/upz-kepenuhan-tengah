<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;

/**
 * Format baku response AJAX: { status, message, data }.
 * Dibaca oleh public/assets/app/js/base-ajax.js (res.status === "success").
 * $msg = teks pesan; pesan CRUD umum pakai ConstantsHelper::MSG_*.
 */
class ResponseHelper
{
    public static function successResponse($msg = null, $data = null): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => $msg ?? ConstantsHelper::MSG_SUCCESS_PROCESS,
            'data' => $data,
        ]);
    }

    public static function errorResponse($msg = null, $error = null, $data = null, $code = 500): JsonResponse
    {
        $response = [
            'status' => 'error',
            'message' => $msg ?? ConstantsHelper::MSG_FAILED_PROCESS,
            'data' => $data,
        ];

        // Detail error teknis hanya dikirim saat debug.
        if (config('app.debug')) {
            $response['error'] = $error;
        }

        return response()->json($response, $code);
    }
}
