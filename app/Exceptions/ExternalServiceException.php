<?php

namespace App\Exceptions;

use RuntimeException;

/** Kegagalan/penolakan layanan pihak ketiga (pembayaran, ongkir, peta). Pesannya aman ditampilkan ke pengguna. */
class ExternalServiceException extends RuntimeException
{
    public function __construct(string $message, public readonly int $httpStatus = 502)
    {
        parent::__construct($message);
    }
}
