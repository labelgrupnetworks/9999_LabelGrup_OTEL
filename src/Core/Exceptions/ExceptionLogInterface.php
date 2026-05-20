<?php

namespace LokiLogging\Core\Exceptions;

use LokiLogging\Core\Data\ExceptionData;
use LokiLogging\Core\Enums\Severity;

interface ExceptionLogInterface
{
    public static function data(\Throwable $exception): ExceptionData;

    public static function severity(\Throwable $exception): Severity;
}
