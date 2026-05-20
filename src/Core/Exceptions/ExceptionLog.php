<?php

namespace LokiLogging\Core\Exceptions;

use LokiLogging\Core\Data\ExceptionData;
use LokiLogging\Core\Enums\Severity;
use Symfony\Component\HttpFoundation\Response;

class ExceptionLog implements ExceptionLogInterface
{
    public static function data(\Throwable $exception): ExceptionData
    {
        return ExceptionData::fromException($exception);
    }

    public static function severity(\Throwable $exception): Severity
    {
        if ($exception->getCode() >= Response::HTTP_INTERNAL_SERVER_ERROR) {
            return Severity::ERROR;
        }

        if ($exception->getCode() >= Response::HTTP_OK && $exception->getCode() < Response::HTTP_MULTIPLE_CHOICES) {
            return Severity::DEBUG;
        }

        return Severity::WARNING;
    }
}
