<?php

namespace LokiLogging;

use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Queue;
use LokiLogging\Core\Context\ContextInterface;
use LokiLogging\Core\Formatter\Formatter;
use LokiLogging\Core\Loki\LokiHandler;
use LokiLogging\Core\Processor\Processor;
use LokiLogging\Core\TracingManager\CommandTracingManager;
use LokiLogging\Core\TracingManager\JobTracingManager;
use LokiLogging\Exception\LokiLoggingException;
use LokiLogging\Formatter\OpenTelemetryFormatter;
use Monolog\Formatter\FormatterInterface;
use Monolog\Level;
use Monolog\Logger;
use OpenTelemetry\API\Trace\TracerInterface;
use OpenTelemetry\SDK\Common\Attribute\Attributes;
use OpenTelemetry\SDK\Resource\ResourceInfo;
use OpenTelemetry\SDK\Trace\TracerProvider;

class LokiLoggingServiceProvider extends \Illuminate\Support\ServiceProvider
{
    /**
     * @throws \LokiLogging\Exception\LokiLoggingException
     */
    public function boot(): void
    {
        $this->publishConfig();
        $command_manager = $this->bootCommandTracingManager();
        $job_manager = $this->bootJobTracingManager();

        $this->app->terminating(function () use ($command_manager, $job_manager) {
            $job_manager->terminate();
            $command_manager->terminate();
            $this->app->make(TracerProvider::class)->shutdown();
        });
    }

    /**
     * @throws \LokiLogging\Exception\LokiLoggingException
     */
    public function register(): void
    {
        $this->registerConfig();
        $this->validateConfig();

        $this->app->singleton(ResourceInfo::class, function () {
            return ResourceInfo::create(Attributes::create([
                'service_name' => LokiLoggingConfig::serviceName(),
                'environment' => app()->environment()
            ]));
        });

        $this->app->singleton(OpenTelemetryFormatter::class, function ($app) {
            return new OpenTelemetryFormatter($app->make(ResourceInfo::class));
        });

        $this->app->singleton(TracerProvider::class, function ($app) {
            return new TracerProvider(resource: $app->make(ResourceInfo::class));
        });

        $this->app->singleton(TracerInterface::class, function ($app) {
            return $app->make(TracerProvider::class)->getTracer(config('app.name'));
        });

        $this->registerDriver();
    }

    private function bootCommandTracingManager(): CommandTracingManager
    {
        $command_manager = new CommandTracingManager($this->app->make(TracerInterface::class));
        $this->app['events']->listen(CommandStarting::class, [$command_manager, 'onCommandStarting']);
        $this->app['events']->listen(CommandFinished::class, [$command_manager, 'onCommandFinished']);

        return $command_manager;
    }

    private function bootJobTracingManager(): JobTracingManager
    {
        $job_manager = new JobTracingManager($this->app->make(TracerInterface::class));

        Queue::createPayloadUsing([$job_manager, 'buildQueuePayload']);

        $this->app['events']->listen(JobProcessing::class, [$job_manager, 'onJobProcessing']);
        $this->app['events']->listen(JobProcessed::class, [$job_manager, 'onJobProcessed']);
        $this->app['events']->listen(JobExceptionOccurred::class, [$job_manager, 'onJobExceptionOccurred']);
        $this->app['events']->listen(JobFailed::class, [$job_manager, 'onJobFailed']);

        return $job_manager;
    }

    /**
     * @throws \LokiLogging\Exception\LokiLoggingException
     */
    private function makeFormatter($app, string $class): FormatterInterface
    {
        if (!class_exists($class)) {
            throw new LokiLoggingException('LOKILOG-LEHLL-00001', "Loki formatter class [$class] does not exist.");
        }

        $formatter = $app->make($class);

        if (!$formatter instanceof FormatterInterface) {
            throw new LokiLoggingException('LOKILOG-LEHLL-00002', "Loki formatter [$class] must implement " . FormatterInterface::class);
        }

        return $formatter;
    }

    private function publishConfig(): void
    {
        $this->publishes([
            __DIR__ . '/../config/loki-logging.php' => config_path('loki-logging.php')
        ], config_path('loki-logging.php'));
    }

    private function registerConfig(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/loki-logging.php', 'loki-logging');
    }

    private function registerDriver(): void
    {
        $this->callAfterResolving('log', function ($log, $app) {
            $log->extend('loki', function ($app, array $config) {
                $handler = $app->make(LokiHandler::class, ['level' => $config['level'] ?? Level::Debug]);
                foreach ($config['processors'] ?? [] as $processor) {
                    $handler->pushProcessor($app->make($processor));
                }

                if ($formatter = $this->resolveFormatter($app, $config)) {
                    $handler->setFormatter($formatter);
                }

                return new Logger('loki', [$handler]);
            });
        });
    }

    /**
     * @throws \LokiLogging\Exception\LokiLoggingException
     */
    private function resolveFormatter($app, array $config): ?FormatterInterface
    {
        $channel_formatter = $config['formatter'] ?? null;

        if ($channel_formatter && $channel_formatter !== 'default') {
            return $this->makeFormatter($app, $channel_formatter);
        }

        if ($package_formatter = LokiLoggingConfig::formatter()) {
            return $this->makeFormatter($app, $package_formatter);
        }

        return null;
    }

    /**
     * @throws \LokiLogging\Exception\LokiLoggingException
     */
    private function validateConfig(): void
    {
        $this->validateConfigContext();
        $this->validateConfigFormatter();
    }

    /**
     * @throws \LokiLogging\Exception\LokiLoggingException
     */
    private function validateConfigContext(): void
    {
        if (!$context = LokiLoggingConfig::context()) {
            return;
        }

        if (!is_subclass_of($context, ContextInterface::class)) {
            throw new LokiLoggingException('LOKILOG-LEHLL-00003', "Loki Context $context not implement " . ContextInterface::class);
        }
    }

    /**
     * @throws \LokiLogging\Exception\LokiLoggingException
     */
    private function validateConfigFormatter(): void
    {
        if (!$formatter = LokiLoggingConfig::formatter()) {
            return;
        }

        if (!is_subclass_of($formatter, Formatter::class)) {
            throw new LokiLoggingException('LOKILOG-LEHLL-00004', "Loki formatter [$formatter] must extend " . Formatter::class);
        }
    }
}
