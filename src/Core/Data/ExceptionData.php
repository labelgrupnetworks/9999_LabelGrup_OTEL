<?php

namespace LokiLogging\Core\Data;

class ExceptionData
{
    private const MAX_TRACE_LINES = 5;

    public function __construct(
        private string $class,
        private int|string $code,
        private string $message,
        private string $file,
        private int $line,
        private array $trace = [],
        private ?string $error_code = null,
        private array $extra_data = [],
    ) {
    }

    public static function fromException(\Throwable $exception): self
    {
        return new self(
            class: get_class($exception),
            code: $exception->getCode(),
            message: $exception->getMessage(),
            file: $exception->getFile(),
            line: $exception->getLine(),
            trace: self::formatTrace($exception),
        );
    }

    public function getClass(): string
    {
        return $this->class;
    }

    public function getCode(): int|string
    {
        return $this->code;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getFile(): string
    {
        return $this->file;
    }

    public function getLine(): int
    {
        return $this->line;
    }

    public function getErrorCode(): ?string
    {
        return $this->error_code;
    }

    public function getExtraData(): array
    {
        return $this->extra_data;
    }

    public function toArray(): array
    {
        $data = [
            'class' => $this->class,
            'code' => $this->code,
            'file' => $this->file . ':' . $this->line,
            'trace' => $this->trace,
        ];

        if ($this->error_code !== null) {
            $data['error_code'] = $this->error_code;
        }

        if (!empty($this->extra_data)) {
            $data['extra_data'] = $this->extra_data;
        }

        return $data;
    }

    public function withErrorCode(?string $errorCode): static
    {
        $this->error_code = $errorCode;

        return $this;
    }

    public function withExtraData(array $extraData): static
    {
        $this->extra_data = array_merge($this->extra_data, $extraData);

        return $this;
    }

    private static function formatTrace(\Throwable $exception): array
    {
        return array_map(
            static fn (array $frame): string =>
                ($frame['file'] ?? '[internal]') . ':' . ($frame['line'] ?? '?')
                . ' ' . ($frame['class'] ?? '') . ($frame['type'] ?? '') . ($frame['function'] ?? '()'),
            array_slice($exception->getTrace(), 0, self::MAX_TRACE_LINES)
        );
    }
}
