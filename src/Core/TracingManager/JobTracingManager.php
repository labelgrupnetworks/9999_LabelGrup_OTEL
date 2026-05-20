<?php

namespace LokiLogging\Core\TracingManager;

use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use OpenTelemetry\API\Trace\Propagation\TraceContextPropagator;
use OpenTelemetry\API\Trace\Span;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\API\Trace\TracerInterface;
use OpenTelemetry\Context\Context;

class JobTracingManager
{
    private array $job_spans = [];

    public function __construct(private readonly TracerInterface $tracer)
    {
    }

    public function buildQueuePayload(string $connection, string $queue, array $payload): array
    {
        $carrier = [];
        TraceContextPropagator::getInstance()->inject($carrier);

        return ['_otel' => $carrier ?: null];
    }

    public function onJobExceptionOccurred(JobExceptionOccurred $event): void
    {
        $this->endJobSpan($this->jobKey($event->job), success: false, exception: $event->exception);
    }

    public function onJobFailed(JobFailed $event): void
    {
        $this->endJobSpan($this->jobKey($event->job), success: false, exception: $event->exception);
    }

    public function onJobProcessed(JobProcessed $event): void
    {
        $this->endJobSpan($this->jobKey($event->job), success: true);
    }

    public function onJobProcessing(JobProcessing $event): void
    {
        $carrier = $event->job->payload()['_otel'] ?? [];
        $parent_context = TraceContextPropagator::getInstance()->extract($carrier);
        $remote_span = Span::fromContext($parent_context);

        if (!$remote_span->getContext()->isValid()) {
            $parent_context = Context::getRoot();
        }

        $span = $this->tracer
            ->spanBuilder('job ' . $event->job->resolveName())
            ->setParent($parent_context)
            ->setSpanKind(SpanKind::KIND_CONSUMER)
            ->setAttribute('messaging.system', $event->connectionName)
            ->setAttribute('messaging.destination', $event->job->getQueue())
            ->startSpan();

        $key = $this->jobKey($event->job);
        $this->job_spans[$key] = [$span, $span->activate()];
    }

    public function terminate(): void
    {
        foreach ($this->job_spans as [$span, $scope]) {
            $span->end();
            $scope->detach();
        }

        $this->job_spans = [];
    }

    private function endJobSpan(string $key, bool $success, ?\Throwable $exception = null): void
    {
        if (!isset($this->job_spans[$key])) {
            return;
        }

        [$span, $scope] = $this->job_spans[$key];

        if ($exception !== null) {
            $span->recordException($exception);
        }

        $span->setStatus($success ? StatusCode::STATUS_OK : StatusCode::STATUS_ERROR);
        $span->end();
        $scope->detach();

        unset($this->job_spans[$key]);
    }

    private function jobKey(object $job): string
    {
        return method_exists($job, 'uuid') && $job->uuid() ? $job->uuid() : (string) spl_object_id($job);
    }
}
