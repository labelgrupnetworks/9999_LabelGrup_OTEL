<?php

namespace LokiLogging\Exception;

use LokiLogging\Core\Exceptions\ExceptionLog;
use LokiLogging\Helpers\LokiExceptionLog;

class LokiLoggingExceptionLogger
{
    public const DEFAULT_EXCEPTION_LOG = ExceptionLog::class;

    /**
     * @throws \LokiLogging\Exception\LokiLoggingException
     */
    public static function log(\Throwable $exception): void
    {
        LokiExceptionLog::exception($exception);
    }
}
