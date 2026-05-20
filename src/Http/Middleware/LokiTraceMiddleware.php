<?php

namespace LokiLogging\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use LokiLogging\Core\Enums\Type;
use OpenTelemetry\API\Baggage\Baggage;
use OpenTelemetry\API\Baggage\BaggageInterface;
use OpenTelemetry\API\Trace\Propagation\TraceContextPropagator;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\API\Trace\TracerInterface;
use OpenTelemetry\Context\Context;
use Symfony\Component\HttpFoundation\Response;

class LokiTraceMiddleware
{
    public function __construct(
        private readonly TracerInterface $tracer
    ) {
    }

    /**
     * @throws \Throwable
     */
    public function handle(Request $request, \Closure $next): Response
    {
        $context = TraceContextPropagator::getInstance()->extract($request->headers->all());

        $span = $this->tracer
            ->spanBuilder('HTTP ' . $request->method() . ' ' . $request->path())
            ->setSpanKind(SpanKind::KIND_SERVER)
            ->setParent($context)
            ->startSpan();

        $scope = $span->activate();

        try {
            $response = $next($request);
            $response->isServerError()
                ? $span->setStatus(StatusCode::STATUS_ERROR, 'HTTP ' . $response->getStatusCode())
                : $span->setStatus(StatusCode::STATUS_OK);

            $baggageScope = Context::getCurrent()->withContextValue($this->getBaggage($request, $response))->activate();
            $this->logResponse($response);

            return $response;
        } catch (\Throwable $e) {
            $span->recordException($e);
            $span->setStatus(StatusCode::STATUS_ERROR, $e->getMessage());

            throw $e;
        } finally {
            if (isset($response)) {
                ($baggageScope ?? null)?->detach();
                $scope->detach();
                $span->end();
            } else {
                app()->terminating(function () use ($span, $scope) {
                    $scope->detach();
                    $span->end();
                });
            }
        }
    }

    protected function getBaggage(Request $request, mixed $response): BaggageInterface
    {
        return Baggage::getCurrent()->toBuilder()
            ->set('http.method', $request->method())
            ->set('http.route', $request->route()?->uri() ?? $request->path())
            ->set('http.ip', $request->ip() ?? '')
            ->set('http.status_code', (string) $response->getStatusCode())
            ->set('type', Type::MIDDLEWARE->value)
            ->build();
    }

    protected function logResponse(Response $response): void
    {
        $status = Response::$statusTexts[$response->getStatusCode()] ?? 'Unknown';

        if ($response->isClientError()) {
            Log::warning($status);

            return;
        }

        if ($response->isServerError()) {
            Log::error($status);

            return;
        }

        Log::debug($status);
    }
}
