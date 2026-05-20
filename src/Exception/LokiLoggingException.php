<?php

namespace LokiLogging\Exception;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class LokiLoggingException extends \Exception
{
    protected array $data = [];

    public function __construct(
        public string $error_code,
        public string $error_message,
        public int $http_code = Response::HTTP_INTERNAL_SERVER_ERROR,
        public ?array $report_data = [],
        public ?array $response = [],
        public bool $should_render = true
    ) {
        parent::__construct($error_message, $http_code);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'http_code' => $this->getCode(),
            'system_error' => $this->error_code
        ], $this->getCode());
    }
}
