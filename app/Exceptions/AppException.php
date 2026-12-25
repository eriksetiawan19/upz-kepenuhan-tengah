<?php

namespace App\Exceptions;

use Exception;

/**
 * Error domain yang pesannya aman ditampilkan ke user.
 * Kode exception dipakai sebagai HTTP status (400–599), selain itu 500.
 */
class AppException extends Exception
{
    public function __construct(string $message = '', int $code = 500, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    public function status(): int
    {
        $code = $this->getCode();

        return $code >= 400 && $code <= 599 ? $code : 500;
    }
}
