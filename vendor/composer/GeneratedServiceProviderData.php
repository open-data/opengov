<?php declare(strict_types=1);
namespace Nevay\SPI;

/**
 * @internal 
 */
final class GeneratedServiceProviderData {

    public const VERSION = 1;

    /**
     * @param class-string $service
     * @return list<class-string>
     */
    public static function providers(string $service): array {
        return match ($service) {
            default => [],
            \OpenTelemetry\API\Configuration\Config\ComponentProvider::class => [
                \OpenTelemetry\API\Baggage\Propagation\Config\TextMapPropagatorBaggage::class, // open-telemetry/api 1.14.0 (extra.spi)
                \OpenTelemetry\API\Trace\Propagation\Config\TextMapPropagatorTraceContext::class, // open-telemetry/api 1.14.0 (extra.spi)
                \OpenTelemetry\Contrib\Otlp\Config\LogRecordExporterOtlpFile::class, // open-telemetry/exporter-otlp 1.8.0 (extra.spi)
                \OpenTelemetry\Contrib\Otlp\Config\LogRecordExporterOtlpHttp::class, // open-telemetry/exporter-otlp 1.8.0 (extra.spi)
                \OpenTelemetry\Contrib\Otlp\Config\MetricExporterOtlpFile::class, // open-telemetry/exporter-otlp 1.8.0 (extra.spi)
                \OpenTelemetry\Contrib\Otlp\Config\MetricExporterOtlpHttp::class, // open-telemetry/exporter-otlp 1.8.0 (extra.spi)
                \OpenTelemetry\Contrib\Otlp\Config\SpanExporterOtlpFile::class, // open-telemetry/exporter-otlp 1.8.0 (extra.spi)
                \OpenTelemetry\Contrib\Otlp\Config\SpanExporterOtlpHttp::class, // open-telemetry/exporter-otlp 1.8.0 (extra.spi)
            ],
            \OpenTelemetry\API\Instrumentation\AutoInstrumentation\HookManagerInterface::class => [
                ...((true && (($r = new \Nevay\SPI\ServiceProviderDependency\ExtensionDependency('opentelemetry', '^1.0'))->hash() !== false && $r->isSatisfied())) ? [
                \OpenTelemetry\API\Instrumentation\AutoInstrumentation\ExtensionHookManager::class, // open-telemetry/api 1.14.0 (extra.spi)
                ] : []),
            ],
            \OpenTelemetry\API\Configuration\ConfigEnv\EnvComponentLoader::class => [
                \OpenTelemetry\API\Instrumentation\Configuration\General\ConfigEnv\EnvComponentLoaderHttpConfig::class, // open-telemetry/sdk 1.21.0 (extra.spi)
                \OpenTelemetry\API\Instrumentation\Configuration\General\ConfigEnv\EnvComponentLoaderPeerConfig::class, // open-telemetry/sdk 1.21.0 (extra.spi)
                \OpenTelemetry\SDK\ConfigEnv\Trace\SpanSuppressionStrategySemConv::class, // open-telemetry/sdk 1.21.0 (extra.spi)
                \OpenTelemetry\SDK\ConfigEnv\Trace\SpanSuppressionStrategySpanKind::class, // open-telemetry/sdk 1.21.0 (extra.spi)
                \OpenTelemetry\SDK\ConfigEnv\Distribution\DistributionConfigurationSdk::class, // open-telemetry/sdk 1.21.0 (extra.spi)
            ],
            \OpenTelemetry\SDK\Common\Configuration\Resolver\ResolverInterface::class => [
            ],
            \OpenTelemetry\SDK\RegistrarInterface::class => [
                \OpenTelemetry\SDK\SdkRegistrar::class, // open-telemetry/sdk 1.21.0 ("_register.php")
                \OpenTelemetry\Contrib\Otlp\Registrar::class, // open-telemetry/exporter-otlp 1.8.0 ("_register.php")
            ],
        };
    }
}