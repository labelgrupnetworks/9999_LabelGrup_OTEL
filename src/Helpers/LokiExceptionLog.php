<?php

namespace LokiLogging\Helpers;

use Illuminate\Support\Facades\Log;
use LokiLogging\Core\Data\ExceptionData;
use LokiLogging\Core\Enums\Severity;
use LokiLogging\Core\Enums\Type;
use LokiLogging\Core\Exceptions\ExceptionLogInterface;
use LokiLogging\Exception\LokiLoggingException;
use LokiLogging\Exception\LokiLoggingExceptionLogger;
use LokiLogging\LokiLoggingConfig;
use OpenTelemetry\API\Baggage\Baggage;
use OpenTelemetry\Context\Context;

class LokiExceptionLog
{
    public static function alert(ExceptionData $data): void
    {
        self::log(Severity::ALERT, $data);
    }

    public static function critical(ExceptionData $data): void
    {
        self::log(Severity::CRITICAL, $data);
    }

    public static function debug(ExceptionData $data): void
    {
        self::log(Severity::DEBUG, $data);
    }

    public static function emergency(ExceptionData $data): void
    {
        self::log(Severity::EMERGENCY, $data);
    }

    public static function error(ExceptionData $data): void
    {
        self::log(Severity::ERROR, $data);
    }

    /**
     * @throws \LokiLogging\Exception\LokiLoggingException
     */
    public static function exception(\Throwable $exception): void
    {
        $exception_log_class = self::getExceptionLogClass($exception);

        if (!$exception_log_class) {
            $exception_log_class = LokiLoggingExceptionLogger::DEFAULT_EXCEPTION_LOG;
        }

        if (!is_subclass_of($exception_log_class, ExceptionLogInterface::class)) {
            throw new LokiLoggingException('LOKILOG-LEHLL-00001', "ExceptionLog $exception_log_class not implement " . ExceptionLogInterface::class);
        }

        self::log($exception_log_class::severity($exception), $exception_log_class::data($exception));
    }

    public static function getExceptionLogClass(\Throwable $exception): ?string
    {
        foreach (LokiLoggingConfig::exceptionsLogs() as $exception_class => $log_class) {
            if ($exception instanceof $exception_class) {
                return $log_class;
            }
        }

        return null;
    }

    public static function info(ExceptionData $data): void
    {
        self::log(Severity::INFO, $data);
    }

    public static function notice(ExceptionData $data): void
    {
        self::log(Severity::NOTICE, $data);
    }

    public static function warning(ExceptionData $data): void
    {
        self::log(Severity::WARNING, $data);
    }

    protected static function log(Severity $severity, ExceptionData $data): void
    {
        $log_method = $severity->value;
        $baggage = Baggage::getCurrent()->toBuilder()->set('type', Type::EXCEPTION->value)->build();
        $baggageScope = Context::getCurrent()->withContextValue($baggage)->activate();

        try {
            Log::$log_method($data->getMessage(), ['exception' => $data]);
        } finally {
            $baggageScope->detach();
        }
    }
}
