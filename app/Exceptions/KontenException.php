<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Support\MessageBag;
use Throwable;

class KontenException extends DomainException
{
    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
        public readonly ?MessageBag $galat = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Membuat pengecualian domain dari kumpulan galat validasi per kolom.
     */
    public static function dariValidasi(MessageBag $galat): self
    {
        return new self(
            message: $galat->first(),
            galat: $galat,
        );
    }
}
