<?php
declare(strict_types=1);

namespace App\Support;

/** 422 VALIDATION_FAILED dengan error per field. */
final class ValidationException extends HttpException
{
    public function __construct(array $fields, string $message = 'Ada isian yang perlu diperbaiki.')
    {
        parent::__construct(422, 'VALIDATION_FAILED', $message, $fields);
    }
}
