<?php

namespace LokiLogging\Core\Processor;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use OpenTelemetry\API\Baggage\Baggage;
use OpenTelemetry\API\Trace\Span;

class Processor implements ProcessorInterface
{
    public function __invoke(LogRecord $record): LogRecord
    {
        $span_context = Span::getCurrent()->getContext();

        if (!$span_context->isValid()) {
            return $record;
        }

        $extra = array_merge($record->extra, [
            'trace_id' => $span_context->getTraceId(),
            'span_id' => $span_context->getSpanId(),
            'trace_flags' => $span_context->getTraceFlags()
        ]);

        foreach (Baggage::getCurrent()->getAll() as $key => $entry) {
            $extra[$key] = $entry->getValue();
        }

        return $record->with(extra: $extra);
    }
}
