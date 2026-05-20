<?php

namespace LokiLogging\Test\Helpers;

use LokiLogging\Helpers\LokiTrace;
use OpenTelemetry\API\Trace\Span;
use OpenTelemetry\API\Trace\SpanContext;
use OpenTelemetry\API\Trace\TraceFlags;
use PHPUnit\Framework\TestCase;

class LokiTraceTest extends TestCase
{
    private const TRACE_ID = '0af7651916cd43dd8448eb211c80319c';
    private const SPAN_ID = 'b7ad6b7169203331';

    public function test_trace_id_is_null_when_no_active_span(): void
    {
        $this->assertNull(LokiTrace::traceId());
    }

    public function test_span_id_is_null_when_no_active_span(): void
    {
        $this->assertNull(LokiTrace::spanId());
    }

    public function test_context_returns_null_values_when_no_active_span(): void
    {
        $context = LokiTrace::context();

        $this->assertNull($context['trace_id']);
        $this->assertNull($context['span_id']);
    }

    public function test_trace_id_returns_current_trace_id_when_span_is_active(): void
    {
        $scope = $this->activateSpan(self::TRACE_ID, self::SPAN_ID);

        try {
            $this->assertSame(self::TRACE_ID, LokiTrace::traceId());
        } finally {
            $scope->detach();
        }
    }

    public function test_span_id_returns_current_span_id_when_span_is_active(): void
    {
        $scope = $this->activateSpan(self::TRACE_ID, self::SPAN_ID);

        try {
            $this->assertSame(self::SPAN_ID, LokiTrace::spanId());
        } finally {
            $scope->detach();
        }
    }

    public function test_context_returns_trace_and_span_id_when_span_is_active(): void
    {
        $scope = $this->activateSpan(self::TRACE_ID, self::SPAN_ID);

        try {
            $context = LokiTrace::context();

            $this->assertSame(self::TRACE_ID, $context['trace_id']);
            $this->assertSame(self::SPAN_ID, $context['span_id']);
        } finally {
            $scope->detach();
        }
    }

    private function activateSpan(string $trace_id, string $span_id): \OpenTelemetry\Context\ScopeInterface
    {
        return Span::wrap(SpanContext::create($trace_id, $span_id, TraceFlags::DEFAULT))->activate();
    }
}
