<?php
declare(strict_types=1);

namespace UploadSeguro;

final class UploadRejectedException extends \RuntimeException
{
    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }
}
