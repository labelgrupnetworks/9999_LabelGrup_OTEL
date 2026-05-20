<?php

namespace LokiLogging\Test\Formatter;

use LokiLogging\Core\Data\ExceptionData;
use LokiLogging\Core\Enums\Type;
use LokiLogging\Formatter\OpenTelemetryFormatter;
use LokiLogging\Test\TestCase;
use Monolog\Level;
use Monolog\LogRecord;
use OpenTelemetry\SDK\Common\Attribute\Attributes;
use OpenTelemetry\SDK\Resource\ResourceInfo;

class OpenTelemetryFormatterTest extends TestCase
{
    private OpenTelemetryFormatter $formatter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->formatter = new OpenTelemetryFormatter(
            ResourceInfo::create(Attributes::create(['service_name' => 'my-service', 'environment' => 'testing']))
        );
    }

    public function test_log_data_contains_all_expected_keys(): void
    {
        $data = $this->formatter->logData($this->makeRecord('Message', Level::Info), []);
        $keys = [
            'body',
            'context',
            'env',
            'error_code',
            'http.method',
            'http.route',
            'http.status_code',
            'severity',
            'severity_number',
            'service_name',
            'span_id',
            'type',
            'trace_flags',
            'trace_id',
            'user_id'
        ];

        foreach ($keys as $key) {
            $this->assertArrayHasKey($key, $data, "Missing key: $key");
        }
    }

    public function test_body_is_the_log_message(): void
    {
        $data = $this->formatter->logData($this->makeRecord('Hello world', Level::Info), []);
        $this->assertSame('Hello world', $data['body']);
    }

    public function test_severity_is_the_uppercased_level_name(): void
    {
        $data = $this->formatter->logData($this->makeRecord('Message', Level::Warning), []);
        $this->assertSame('WARNING', $data['severity']);
    }

    /** @dataProvider levelToSeverityNumber */
    public function test_severity_number_maps_monolog_level_to_otel_number(Level $level, int $expected): void
    {
        $data = $this->formatter->logData($this->makeRecord('Message', $level), []);
        $this->assertSame($expected, $data['severity_number']);
    }

    public function levelToSeverityNumber(): array
    {
        return [
            'DEBUG' => [Level::Debug, 5],
            'INFO' => [Level::Info, 9],
            'NOTICE' => [Level::Notice, 10],
            'WARNING' => [Level::Warning, 13],
            'ERROR' => [Level::Error, 17],
            'CRITICAL' => [Level::Critical, 21],
            'ALERT' => [Level::Alert, 22],
            'EMERGENCY' => [Level::Emergency, 24]
        ];
    }

    public function test_type_defaults_to_log_when_not_present_in_extra(): void
    {
        $data = $this->formatter->logData($this->makeRecord('Message', Level::Info), []);
        $this->assertSame(Type::LOG->value, $data['type']);
    }

    public function test_trace_id_and_span_id_are_null_when_no_active_span(): void
    {
        $data = $this->formatter->logData($this->makeRecord('Message', Level::Info), []);
        $this->assertNull($data['trace_id']);
        $this->assertNull($data['span_id']);
    }

    public function test_service_name_and_env_come_from_resource_attributes(): void
    {
        $data = $this->formatter->logData($this->makeRecord('Message', Level::Info), []);
        $this->assertSame('my-service', $data['service_name']);
        $this->assertSame('testing', $data['env']);
    }

    public function test_error_code_is_extracted_from_exception_data_in_context(): void
    {
        $exceptionData = ExceptionData::fromException(new \RuntimeException('Error'))->withErrorCode('SYS-001');
        $record = $this->makeRecord('Error occurred', Level::Error, ['exception' => $exceptionData]);
        $data = $this->formatter->logData($record, []);
        $this->assertSame('SYS-001', $data['error_code']);
    }

    /** @dataProvider arrayExceptionErrorCodeKeys */
    public function test_error_code_is_extracted_from_exception_array_by_key(string $key): void
    {
        $record = $this->makeRecord('Error', Level::Error, ['exception' => [$key => 'SYS-002']]);
        $data = $this->formatter->logData($record, []);

        $this->assertSame('SYS-002', $data['error_code']);
    }

    public function arrayExceptionErrorCodeKeys(): array
    {
        return [
            'error_code' => ['error_code'],
            'errorCode' => ['errorCode'],
            'system_error' => ['system_error'],
        ];
    }

    public function test_context_passed_in_is_merged_into_log_data_context(): void
    {
        $data = $this->formatter->logData($this->makeRecord('Message', Level::Info), ['user' => 'Alice']);

        $this->assertSame(['user' => 'Alice'], $data['context']);
    }

    public function test_format_returns_valid_json_containing_the_message(): void
    {
        $json = $this->formatter->format($this->makeRecord('Test message', Level::Info));
        $decoded = json_decode($json, true);
        $this->assertIsArray($decoded);
        $this->assertSame('Test message', $decoded['body']);
    }

    public function test_format_batch_returns_one_json_string_per_record(): void
    {
        $results = $this->formatter->formatBatch([
            $this->makeRecord('First', Level::Info),
            $this->makeRecord('Second', Level::Warning),
        ]);

        $this->assertCount(2, $results);

        foreach ($results as $json) {
            $this->assertJson($json);
        }
    }

    private function makeRecord(string $message, Level $level, array $context = []): LogRecord
    {
        return new LogRecord(
            datetime: new \DateTimeImmutable,
            channel: 'test',
            level: $level,
            message: $message,
            context: $context
        );
    }
}
