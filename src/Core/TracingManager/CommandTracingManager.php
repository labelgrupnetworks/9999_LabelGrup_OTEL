<?php

namespace LokiLogging\Core\TracingManager;

use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use OpenTelemetry\API\Trace\Span;
use OpenTelemetry\API\Trace\SpanInterface;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\API\Trace\TracerInterface;
use OpenTelemetry\Context\ScopeInterface;

class CommandTracingManager
{
    private const DAEMON_COMMANDS = ['queue:work', 'queue:listen', 'horizon', 'horizon:work'];

    private ?SpanInterface $cli_span = null;
    private ?ScopeInterface $cli_scope = null;
    private bool $cli_command_succeeded = true;

    public function __construct(private readonly TracerInterface $tracer)
    {
    }

    public function onCommandFinished(CommandFinished $event): void
    {
        $this->cli_command_succeeded = $event->exitCode === 0;
    }

    public function onCommandStarting(CommandStarting $event): void
    {
        if (in_array($event->command, self::DAEMON_COMMANDS, strict: true)) {
            return;
        }

        if (Span::getCurrent()->getContext()->isValid()) {
            return;
        }

        $span = $this->tracer
            ->spanBuilder('CLI ' . ($event->command ?? 'artisan'))
            ->setSpanKind(SpanKind::KIND_INTERNAL)
            ->startSpan();

        $this->cli_span = $span;
        $this->cli_scope = $span->activate();
        $this->cli_command_succeeded = true;
    }

    public function terminate(): void
    {
        if ($this->cli_scope === null) {
            return;
        }

        $this->cli_span->setStatus($this->cli_command_succeeded ? StatusCode::STATUS_OK : StatusCode::STATUS_ERROR);
        $this->cli_span->end();
        $this->cli_scope->detach();

        $this->cli_span = null;
        $this->cli_scope = null;
    }
}
