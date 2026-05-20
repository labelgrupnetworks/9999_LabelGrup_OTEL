<?php

namespace LokiLogging\Test\Exception;

use LokiLogging\Exception\LokiLoggingException;
use LokiLogging\Test\TestCase;
use Symfony\Component\HttpFoundation\Response;

class LokiLoggingExceptionTest extends TestCase
{
    public function test_message_is_the_error_message(): void
    {
        $exception = new LokiLoggingException('ERR-001', 'Something failed');
        $this->assertSame('Something failed', $exception->getMessage());
    }

    public function test_code_is_the_http_code(): void
    {
        $exception = new LokiLoggingException('ERR-001', 'Not Found', Response::HTTP_NOT_FOUND);
        $this->assertSame(Response::HTTP_NOT_FOUND, $exception->getCode());
    }

    public function test_default_http_code_is_500(): void
    {
        $exception = new LokiLoggingException('ERR-001', 'Server Error');
        $this->assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getCode());
    }

    public function test_error_code_is_stored_as_public_property(): void
    {
        $exception = new LokiLoggingException('SYS-999', 'Error');
        $this->assertSame('SYS-999', $exception->error_code);
    }

    /**
     * @throws \JsonException
     */
    public function test_render_returns_json_response_with_error_details(): void
    {
        $exception = new LokiLoggingException('ERR-001', 'Something failed', 422);
        $response = $exception->render();
        $body = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        $this->assertSame('Something failed', $body['message']);
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $body['http_code']);
        $this->assertSame('ERR-001', $body['system_error']);
    }
}
