<?php

namespace LokiLogging\Test\Fixtures;

use LokiLogging\Core\Data\ExceptionData;
use LokiLogging\Core\Enums\Severity;
use LokiLogging\Core\Exceptions\ExceptionLogInterface;

class CriticalSeverityExceptionLog implements ExceptionLogInterface
{
    public static function data(\Throwable $exception): ExceptionData
    {
        return ExceptionData::fromException($exception);
    }

    public static function severity(\Throwable $exception): Severity
    {
        return Severity::CRITICAL;
    }
}
