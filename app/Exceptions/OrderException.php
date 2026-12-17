<?php

namespace App\Exceptions;

use RuntimeException;

/** Pelanggaran aturan bisnis pesanan (stok, status, hak akses). Pesannya aman ditampilkan ke pengguna. */
class OrderException extends RuntimeException
{
    public function __construct(string $message, public readonly string $field = 'jumlah')
    {
        parent::__construct($message);
    }
}
