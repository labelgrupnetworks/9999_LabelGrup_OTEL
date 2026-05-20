<?php

namespace LokiLogging\Core\Formatter;

use Monolog\LogRecord;

interface FormatterInterface
{
    public function format(LogRecord $record): string;

    public function logData(LogRecord $record, array $context): array;

    public function formatBatch(array $records): array;
}
