<?php

return [
    'url' => env('LOG_LOKI_URL'),

    'service_name' => env('SERVICE_NAME'),

    'classes' => [
        /**
         * Optional: class that appends custom fields to every log entry.
         * Must implement \LokiLogging\Core\Context\ContextInterface.
         */
        'context' => null,

        /**
         * Optional: custom formatter class for the loki driver.
         * Must extend \LokiLogging\Core\Formatter\Formatter and implement logData().
         * When null, the built-in OpenTelemetryFormatter is used.
         *
         * Can also be overridden per-channel via the 'formatter' key in config/logging.php.
         */
        'formatter' => null,
    ],

    'exceptions_logs' => [
        /*
         * Map exception classes to custom log handlers.
         * Falls back to \LokiLogging\Core\Exceptions\ExceptionLog if no match.
         * Must implement \LokiLogging\Core\Exceptions\ExceptionLogInterface.
         *
         * \App\Exceptions\MyException::class => \App\Exceptions\Loki\MyExceptionLog::class,
         */
    ],
];
