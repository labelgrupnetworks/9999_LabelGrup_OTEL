<?php

namespace LokiLogging\Helpers;

use OpenTelemetry\API\Trace\Span;

class LokiTrace
{
    public static function traceId(): ?string
    {
        $context = Span::getCurrent()->getContext();

        return $context->isValid() ? $context->getTraceId() : null;
    }

    public static function spanId(): ?string
    {
        $context = Span::getCurrent()->getContext();

        return $context->isValid() ? $context->getSpanId() : null;
    }

    public static function context(): array
    {
        $context = Span::getCurrent()->getContext();
        $context_is_valid = $context->isValid();

        return [
            'trace_id' => $context_is_valid ? $context->getTraceId() : null,
            'span_id' => $context_is_valid ? $context->getSpanId() : null
        ];
    }
}
