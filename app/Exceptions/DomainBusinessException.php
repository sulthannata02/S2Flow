<?php

namespace App\Exceptions;

use DomainException;

class DomainBusinessException extends DomainException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 422,
        public readonly ?string $field = null
    ) {
        parent::__construct($message, $statusCode);
    }
}
