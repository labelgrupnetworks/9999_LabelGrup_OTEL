<?php

namespace LokiLogging\Test\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use LokiLogging\Http\Middleware\LokiTraceMiddleware;
use LokiLogging\Test\TestCase;
use OpenTelemetry\API\Trace\SpanBuilderInterface;
use OpenTelemetry\API\Trace\SpanInterface;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\API\Trace\TracerInterface;
use OpenTelemetry\Context\ScopeInterface;
use Symfony\Component\HttpFoundation\Response;

class LokiTraceMiddlewareTest extends TestCase
{
    private SpanInterface $span;
    private LokiTraceMiddleware $middleware;

    protected function setUp(): void
    {
        parent::setUp();

        $scope = $this->createMock(ScopeInterface::class);

        $this->span = $this->createMock(SpanInterface::class);
        $this->span->method('activate')->willReturn($scope);
        $this->span->method('setStatus')->willReturnSelf();

        $spanBuilder = $this->createMock(SpanBuilderInterface::class);
        $spanBuilder->method('setSpanKind')->willReturnSelf();
        $spanBuilder->method('setParent')->willReturnSelf();
        $spanBuilder->method('startSpan')->willReturn($this->span);

        $tracer = $this->createMock(TracerInterface::class);
        $tracer->method('spanBuilder')->willReturn($spanBuilder);

        $this->middleware = new LokiTraceMiddleware($tracer);
    }

    public function test_successful_response_logs_at_debug_level(): void
    {
        Log::shouldReceive('debug')->once()->with('OK');
        $this->middleware->handle(Request::create('/'), fn () => new Response('', Response::HTTP_OK));
    }

    public function test_client_error_response_logs_at_warning_level(): void
    {
        Log::shouldReceive('warning')->once()->with('Not Found');
        $this->middleware->handle(Request::create('/'), fn () => new Response('', Response::HTTP_NOT_FOUND));
    }

    public function test_server_error_response_logs_at_error_level(): void
    {
        Log::shouldReceive('error')->once()->with('Internal Server Error');
        $this->middleware->handle(Request::create('/'), fn () => new Response('', Response::HTTP_INTERNAL_SERVER_ERROR));
    }

    public function test_successful_response_sets_span_status_ok(): void
    {
        $this->span->expects($this->once())->method('setStatus')->with(StatusCode::STATUS_OK);
        Log::shouldReceive('debug');
        $this->middleware->handle(Request::create('/'), fn () => new Response('', Response::HTTP_OK));
    }

    public function test_server_error_response_sets_span_status_error(): void
    {
        $this->span->expects($this->once())->method('setStatus')->with(StatusCode::STATUS_ERROR, 'HTTP 500');
        Log::shouldReceive('error');
        $this->middleware->handle(Request::create('/'), fn () => new Response('', Response::HTTP_INTERNAL_SERVER_ERROR));
    }

    public function test_exception_from_downstream_is_recorded_on_span_and_rethrown(): void
    {
        $this->span
            ->expects($this->once())
            ->method('recordException')
            ->with($this->isInstanceOf(\RuntimeException::class));
        $this->span
            ->expects($this->once())
            ->method('setStatus')
            ->with(StatusCode::STATUS_ERROR, 'Downstream failure');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Downstream failure');

        $this->middleware->handle(Request::create('/'), fn () => throw new \RuntimeException('Downstream failure'));
    }

    public function test_span_is_ended_after_successful_response(): void
    {
        $this->span->expects($this->once())->method('end');
        Log::shouldReceive('debug');
        $this->middleware->handle(Request::create('/'), fn () => new Response('', Response::HTTP_OK));
    }

    public function test_span_name_includes_http_method_and_path(): void
    {
        $tracer = $this->createMock(TracerInterface::class);
        $tracer
            ->expects($this->once())
            ->method('spanBuilder')->with('HTTP GET api/users')
            ->willReturn($this->makePassthroughSpanBuilder());

        Log::shouldReceive('debug');

        (new LokiTraceMiddleware($tracer))->handle(Request::create('/api/users'), fn () => new Response('', Response::HTTP_OK));
    }

    private function makePassthroughSpanBuilder(): SpanBuilderInterface
    {
        $builder = $this->createMock(SpanBuilderInterface::class);
        $builder->method('setSpanKind')->willReturnSelf();
        $builder->method('setParent')->willReturnSelf();
        $builder->method('startSpan')->willReturn($this->span);

        return $builder;
    }
}
