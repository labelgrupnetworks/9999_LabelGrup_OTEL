<?php

namespace LokiLogging\Test;

use LokiLogging\LokiLoggingServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [LokiLoggingServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('loki-logging.url', 'http://loki:3100');
        $app['config']->set('loki-logging.service_name', 'test-service');
    }
}
