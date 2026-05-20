<?php

namespace LokiLogging\Test\Helpers;

use Illuminate\Support\Facades\Log;
use LokiLogging\Exception\LokiLoggingException;
use LokiLogging\Helpers\LokiExceptionLog;
use LokiLogging\Test\Fixtures\CriticalSeverityExceptionLog;
use LokiLogging\Test\TestCase;
use Symfony\Component\HttpFoundation\Response;

class LokiExceptionLogTest extends TestCase
{
    public function test_exception_with_200_code_logs_at_debug_level(): void
    {
        Log::shouldReceive('debug')->once();
        LokiExceptionLog::exception(new \RuntimeException('OK', Response::HTTP_OK));
    }

    public function test_exception_with_404_code_logs_at_warning_level(): void
    {
        Log::shouldReceive('warning')->once();
        LokiExceptionLog::exception(new \RuntimeException('Not Found', Response::HTTP_NOT_FOUND));
    }

    public function test_exception_with_500_code_logs_at_error_level(): void
    {
        Log::shouldReceive('error')->once();
        LokiExceptionLog::exception(new \RuntimeException('Server Error', Response::HTTP_INTERNAL_SERVER_ERROR));
    }

    public function test_exception_uses_custom_log_class_configured_for_exception_type(): void
    {
        config(['loki-logging.exceptions_logs' => [\RuntimeException::class => CriticalSeverityExceptionLog::class]]);

        Log::shouldReceive('critical')->once();
        LokiExceptionLog::exception(new \RuntimeException('Error', Response::HTTP_INTERNAL_SERVER_ERROR));
    }

    public function test_exception_uses_custom_log_class_for_subclass_exceptions(): void
    {
        config(['loki-logging.exceptions_logs' => [\RuntimeException::class => CriticalSeverityExceptionLog::class]]);

        Log::shouldReceive('critical')->once();
        LokiExceptionLog::exception(new \OverflowException('Error', Response::HTTP_INTERNAL_SERVER_ERROR));
    }

    public function test_exception_throws_when_mapped_class_does_not_implement_interface(): void
    {
        config(['loki-logging.exceptions_logs' => [\RuntimeException::class => \stdClass::class]]);

        $this->expectException(LokiLoggingException::class);
        LokiExceptionLog::exception(new \RuntimeException('Error'));
    }

    public function test_get_exception_log_class_returns_null_when_no_mapping_matches(): void
    {
        config(['loki-logging.exceptions_logs' => []]);

        $this->assertNull(LokiExceptionLog::getExceptionLogClass(new \RuntimeException('Error')));
    }

    public function test_get_exception_log_class_returns_configured_class_for_matching_exception(): void
    {
        config(['loki-logging.exceptions_logs' => [\RuntimeException::class => CriticalSeverityExceptionLog::class]]);

        $this->assertSame(
            CriticalSeverityExceptionLog::class,
            LokiExceptionLog::getExceptionLogClass(new \RuntimeException('Error'))
        );
    }

    public function test_get_exception_log_class_uses_first_matching_entry_in_config(): void
    {
        config(['loki-logging.exceptions_logs' => [
            \InvalidArgumentException::class => 'SpecificHandler',
            \RuntimeException::class => 'GenericHandler'
        ]]);

        $this->assertSame(
            'SpecificHandler',
            LokiExceptionLog::getExceptionLogClass(new \InvalidArgumentException('Error'))
        );
    }
}
