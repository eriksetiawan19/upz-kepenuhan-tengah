<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Helper JS template (initAjaxDataTable, select2AjaxInit, ajaxRequest encodePayload)
 * mengirim parameter sebagai JSON base64 url-safe di `d_payload`.
 * Middleware ini mengembalikannya menjadi input request biasa.
 */
class DecodePayload
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->has('d_payload')) {
            $encoded = (string) $request->input('d_payload');
            $json = strtr($encoded, '-_', '+/');
            if ($pad = strlen($json) % 4) {
                $json .= str_repeat('=', 4 - $pad);
            }

            $decoded = json_decode((string) base64_decode($json, true), true);
            if (is_array($decoded)) {
                $request->merge($decoded);
            }

            $request->request->remove('d_payload');
            $request->query->remove('d_payload');
        }

        return $next($request);
    }
}
