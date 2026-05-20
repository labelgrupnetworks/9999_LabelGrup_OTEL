<?php

namespace LokiLogging\Core\Formatter;

use LokiLogging\Core\Context\ContextInterface;
use LokiLogging\Core\Data\ExceptionData;
use LokiLogging\Exception\LokiLoggingException;
use LokiLogging\LokiLoggingConfig;
use Monolog\Formatter\NormalizerFormatter;
use Monolog\Level;
use Monolog\LogRecord;
use OpenTelemetry\SDK\Resource\ResourceInfo;

abstract class Formatter extends NormalizerFormatter implements FormatterInterface
{
    public function __construct(protected readonly ResourceInfo $resource)
    {
        parent::__construct();
    }

    protected const SEVERITY_MAP = [
        Level::Debug->value => 5,
        Level::Info->value => 9,
        Level::Notice->value => 10,
        Level::Warning->value => 13,
        Level::Error->value => 17,
        Level::Critical->value => 21,
        Level::Alert->value => 22,
        Level::Emergency->value => 24
    ];

    /**
     * @throws \LokiLogging\Exception\LokiLoggingException
     * @throws \JsonException
     */
    public function format(LogRecord $record): string
    {
        return json_encode($this->logData($record, $this->getContext($record)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function formatBatch(array $records): array
    {
        return array_map(fn (LogRecord $r) => $this->format($r), $records);
    }

    /**
     * @throws \LokiLogging\Exception\LokiLoggingException
     */
    protected function getContext(LogRecord $record): array
    {
        return [
            ...$this->getContextData(),
            ...array_map(static function (mixed $value) {
                if ($value instanceof ExceptionData) {
                    return $value->toArray();
                }

                return $value;
            }, $record->context)
        ];
    }

    /**
     * @throws \LokiLogging\Exception\LokiLoggingException
     */
    protected function getContextData(): array
    {
        if (!$context_class = LokiLoggingConfig::context()) {
            return [];
        }

        if (!is_subclass_of($context_class, ContextInterface::class)) {
            throw new LokiLoggingException('LOKILOG-LEHLL-00001', "Loki Context $context_class not implement " . ContextInterface::class);
        }

        return $context_class::context();
    }

    protected function getErrorCode(LogRecord $record): ?string
    {
        $exception = $record->context['exception'] ?? null;

        if ($exception instanceof ExceptionData) {
            return $exception->getErrorCode();
        }

        if (is_array($exception)) {
            return $exception['errorCode'] ?? $exception['error_code'] ?? $exception['system_error'];
        }

        return null;
    }
}
