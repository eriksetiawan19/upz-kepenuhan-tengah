<?php

namespace App\Helpers;

/**
 * Enkripsi ID untuk URL & payload (AES-256-CBC, base64 url-safe).
 * Kunci diturunkan dari APP_KEY sehingga tidak ada secret yang di-hardcode.
 *
 * - encode($id)        : unik tiap panggilan (IV acak). Default untuk ID di datatable/URL.
 * - encode($id, false) : deterministik (IV tetap), wajib untuk id opsi select2 (lihat Select2Controller):
 *                         select2 membandingkan id untuk menyembunyikan opsi yang sudah terpilih.
 * - decode($x)           : menerima kedua format (unik dulu, lalu deterministik), jadi request form
 *                         cukup decode biasa walau nilainya berasal dari select2.
 */
class SecurityHelper
{
    private const METHOD = 'aes-256-cbc';

    private static function key(): string
    {
        return hash('sha256', 'id-cipher|' . config('app.key'), true);
    }

    private static function fixedIv(): string
    {
        return substr(hash('sha256', 'id-iv|' . config('app.key'), true), 0, 16);
    }

    private static function base64urlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64urlDecode(string $data): string|false
    {
        return base64_decode(strtr($data, '-_', '+/'), true);
    }

    public static function encode($value, bool $unique = true): string
    {
        $iv = $unique ? random_bytes(16) : self::fixedIv();
        $cipher = openssl_encrypt((string) $value, self::METHOD, self::key(), OPENSSL_RAW_DATA, $iv);

        return self::base64urlEncode(($unique ? $iv : '') . $cipher);
    }

    /** Mengembalikan null bila nilai tidak valid. Mode unik juga menerima format deterministik. */
    public static function decode($encoded, bool $unique = true): ?string
    {
        $plain = self::decodeRaw($encoded, $unique);

        return $plain === null && $unique ? self::decodeRaw($encoded, false) : $plain;
    }

    private static function decodeRaw($encoded, bool $unique): ?string
    {
        if (!is_string($encoded) || $encoded === '') {
            return null;
        }

        $raw = self::base64urlDecode($encoded);
        if ($raw === false) {
            return null;
        }

        if ($unique) {
            if (strlen($raw) <= 16) {
                return null;
            }
            $iv = substr($raw, 0, 16);
            $cipher = substr($raw, 16);
        } else {
            $iv = self::fixedIv();
            $cipher = $raw;
        }

        $plain = openssl_decrypt($cipher, self::METHOD, self::key(), OPENSSL_RAW_DATA, $iv);

        return $plain === false ? null : $plain;
    }

    /** Decode ID dari route; 404 bila tidak valid. */
    public static function decodeOrFail($encoded, bool $unique = true): string
    {
        $id = self::decode($encoded, $unique);
        abort_if($id === null, 404);

        return $id;
    }
}
