<?php

namespace LokiLogging\Core\Loki;

use LokiLogging\Core\Processor\Processor;
use LokiLogging\Formatter\OpenTelemetryFormatter;
use LokiLogging\LokiLoggingConfig;
use Monolog\Formatter\FormatterInterface;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;

class LokiHandler extends AbstractProcessingHandler
{
    public function __construct(
        private readonly OpenTelemetryFormatter $default_formatter,
        Processor $processor,
        int|string|Level $level = Level::Debug,
        bool $bubble = true
    ) {
        parent::__construct($level, $bubble);
        $this->pushProcessor($processor);
    }

    protected function getDefaultFormatter(): FormatterInterface
    {
        return $this->default_formatter;
    }

    protected function timestamp(LogRecord $record): string
    {
        $seconds = (int) $record->datetime->format('U');
        $micros = (int) $record->datetime->format('u');

        return (string) ($seconds * 1_000_000_000 + $micros * 1_000);
    }

    /**
     * @throws \JsonException
     * @throws \LokiLogging\Exception\LokiLoggingException
     */
    protected function write(LogRecord $record): void
    {
        $loki_url = LokiLoggingConfig::url();
        $payload = json_encode(['streams' => [[
            'stream' => [
                'app' => config('app.name'),
                'env' => config('app.env'),
                'level' => strtolower($record->level->name),
            ],
            'values' => [[$this->timestamp($record), $this->default_formatter->format($record)]]
        ]]], JSON_THROW_ON_ERROR);

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\nContent-Length: " . strlen($payload) . "\r\n",
                'content' => $payload,
                'timeout' => 1,
                'ignore_errors' => true,
            ],
        ]);

        @file_get_contents("$loki_url/loki/api/v1/push", false, $context);
    }
}
