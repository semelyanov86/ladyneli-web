<?php

declare(strict_types=1);

namespace App\Services\Vtiger\Exceptions;

use Throwable;

final class VtigerApiException extends VtigerException
{
    public function __construct(
        string $message,
        public readonly ?string $vtigerCode = null,
        public readonly ?string $vtigerMessage = null,
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function isInvalidSession(): bool
    {
        return $this->vtigerCode === 'INVALID_SESSIONID';
    }
}
