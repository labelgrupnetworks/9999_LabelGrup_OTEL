<?php

namespace LokiLogging\Formatter;

use Illuminate\Support\Str;
use LokiLogging\Core\Enums\Type;
use Monolog\LogRecord;

class OpenTelemetryFormatter extends \LokiLogging\Core\Formatter\Formatter
{
    public function logData(LogRecord $record, array $context): array
    {
        $resource = $this->resource->getAttributes();

        return [
            'body' => $record->message,
            'context' => $context,
            'env' => $resource->get('environment'),
            'error_code' => $this->getErrorCode($record),
            'http.method' => $record->extra['http.method'] ?? null,
            'http.route' => $record->extra['http.route'] ?? null,
            'http.status_code' => $record->extra['http.status_code'] ?? null,
            'severity' => Str::upper($record->level->name),
            'severity_number' => self::SEVERITY_MAP[$record->level->value] ?? 9,
            'service_name' => $resource->get('service_name'),
            'span_id' => $record->extra['span_id'] ?? null,
            'type' => $record->extra['type'] ?? Type::LOG->value,
            'trace_flags' => $record->extra['trace_flags'] ?? 0,
            'trace_id' => $record->extra['trace_id'] ?? null,
            'user_id' => auth()->id()
        ];
    }
}
