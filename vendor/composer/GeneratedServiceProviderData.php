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
                \OpenTelemetry\API\Baggage\Propagation\Config\TextMapPropagatorBaggage::class, // open-telemetry/api 1.13.0 (extra.spi)
                \OpenTelemetry\API\Trace\Propagation\Config\TextMapPropagatorTraceContext::class, // open-telemetry/api 1.13.0 (extra.spi)
            ],
            \OpenTelemetry\API\Instrumentation\AutoInstrumentation\HookManagerInterface::class => [
                ...((true && (($r = new \Nevay\SPI\ServiceProviderDependency\ExtensionDependency('opentelemetry', '^1.0'))->hash() !== false && $r->isSatisfied())) ? [
                \OpenTelemetry\API\Instrumentation\AutoInstrumentation\ExtensionHookManager::class, // open-telemetry/api 1.13.0 (extra.spi)
                ] : []),
            ],
            \OpenTelemetry\SDK\RegistrarInterface::class => [
                \OpenTelemetry\Contrib\Otlp\Registrar::class, // open-telemetry/exporter-otlp 1.7.0 ("_register.php")
                \OpenTelemetry\SDK\SdkRegistrar::class, // open-telemetry/sdk 1.19.0 ("_register.php")
            ],
            \OpenTelemetry\API\Configuration\ConfigEnv\EnvComponentLoader::class => [
                \OpenTelemetry\API\Instrumentation\Configuration\General\ConfigEnv\EnvComponentLoaderHttpConfig::class, // open-telemetry/sdk 1.19.0 (extra.spi)
                \OpenTelemetry\API\Instrumentation\Configuration\General\ConfigEnv\EnvComponentLoaderPeerConfig::class, // open-telemetry/sdk 1.19.0 (extra.spi)
                \OpenTelemetry\SDK\ConfigEnv\Trace\SpanSuppressionStrategySemConv::class, // open-telemetry/sdk 1.19.0 (extra.spi)
                \OpenTelemetry\SDK\ConfigEnv\Trace\SpanSuppressionStrategySpanKind::class, // open-telemetry/sdk 1.19.0 (extra.spi)
                \OpenTelemetry\SDK\ConfigEnv\Distribution\DistributionConfigurationSdk::class, // open-telemetry/sdk 1.19.0 (extra.spi)
            ],
            \OpenTelemetry\SDK\Common\Configuration\Resolver\ResolverInterface::class => [
            ],
        };
    }
}