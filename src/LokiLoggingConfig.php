<?php

namespace LokiLogging;

class LokiLoggingConfig
{
    public static function context(): ?string
    {
        return config('loki-logging.classes.context');
    }

    public static function exceptionsLogs(): array
    {
        return config('loki-logging.exceptions_logs', []) ?? [];
    }

    public static function formatter(): ?string
    {
        return config('loki-logging.classes.formatter');
    }

    public static function url(): ?string
    {
        return config('loki-logging.url');
    }

    public static function serviceName(): ?string
    {
        return config('loki-logging.service_name');
    }
}
