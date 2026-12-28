<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Integration;

use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Normalizer\Configuration\NormalizerConfiguration;
use KaririCode\Normalizer\Contract\RuleRegistry;
use KaririCode\Normalizer\Core\AttributeNormalizer;
use KaririCode\Normalizer\Core\InMemoryRuleRegistry;
use KaririCode\Normalizer\Core\NormalizerEngine;
use KaririCode\Normalizer\Exception\ConfigurationException;
use KaririCode\Normalizer\Exception\UnsupportedInputException;
use KaririCode\Normalizer\Integration\DenormalizationProcessor;
use KaririCode\Normalizer\Integration\NormalizationProcessor;
use KaririCode\Normalizer\Provider\NormalizerServiceProvider;
use KaririCode\Normalizer\Tests\Support\Customer;
use KaririCode\Normalizer\Tests\Support\Level;
use KaririCode\Normalizer\Tests\Support\MemoryContainer;
use KaririCode\Normalizer\Tests\Support\ReflectionApplier;
use KaririCode\Normalizer\Tests\Support\ReflectionInspector;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

// ── Unit: IntegrationTest ────────────────────────────────────────────
// The processors and the service provider.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(NormalizationProcessor::class)]
#[CoversClass(DenormalizationProcessor::class)]
#[CoversClass(NormalizerServiceProvider::class)]
final class IntegrationTest extends TestCase
{
    #[Test]
    public function theProcessorsConvertArraysBothWays(): void
    {
        $rules = ['level' => [['enum', ['enum_class' => Level::class]], 'int_to_string'], 'tags' => ['unique_values']];
        $engine = new NormalizerEngine();

        self::assertSame(['level' => '2', 'tags' => ['a'], 'other' => 1], (new NormalizationProcessor($engine, $rules))->process(['level' => Level::High, 'tags' => ['a', 'a'], 'other' => 1]));
        self::assertSame(['level' => Level::High, 'tags' => ['a', 'a']], (new DenormalizationProcessor($engine, $rules))->process(['level' => '2', 'tags' => ['a', 'a']]));
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function notArrays(): iterable
    {
        yield 'a string' => ['{"a":1}', 'string'];
        yield 'an object' => [new stdClass(), 'stdClass'];
        yield 'null' => [null, 'null'];
    }

    #[Test]
    #[DataProvider('notArrays')]
    #[Group('fail-closed')]
    public function theProcessorsTakeArraysOnly(mixed $input, string $type): void
    {
        foreach ([new NormalizationProcessor(new NormalizerEngine(), []), new DenormalizationProcessor(new NormalizerEngine(), [])] as $processor) {
            try {
                $processor->process($input);
                self::fail('The input was accepted.');
            } catch (UnsupportedInputException $exception) {
                self::assertSame("[NRM_3640] The normalizer's processors expect an array of fields, {$type} given.", $exception->getMessage());
            }
        }
    }

    #[Test]
    public function theProviderBindsTheServicesAsSingletons(): void
    {
        $container = new MemoryContainer();
        $configuration = new NormalizerConfiguration(trackChanges: false);
        $events = 0;
        $provider = new NormalizerServiceProvider(configuration: $configuration, observer: static function () use (&$events): void {
            ++$events;
        });
        $provider->register($container);
        $provider->boot();
        $container->instance(PropertyInspector::class, new ReflectionInspector());
        $container->instance(PropertyChangeApplier::class, new ReflectionApplier());

        self::assertSame([RuleRegistry::class, NormalizerEngine::class, AttributeNormalizer::class], $container->singletons);
        $registry = $container->get(RuleRegistry::class);
        $engine = $container->get(NormalizerEngine::class);
        $normalizer = $container->get(AttributeNormalizer::class);
        self::assertInstanceOf(InMemoryRuleRegistry::class, $registry);
        self::assertCount(17, $registry->aliases());
        self::assertInstanceOf(NormalizerEngine::class, $engine);
        self::assertSame($registry, $engine->registry);
        self::assertSame($configuration, $engine->configuration);
        self::assertSame($engine, $container->get(NormalizerEngine::class));
        self::assertInstanceOf(AttributeNormalizer::class, $normalizer);
        self::assertSame('41', $normalizer->normalize(new Customer(age: 41))->get('age'));
        self::assertSame(2, $events);
    }

    #[Test]
    public function theProviderWorksWithItsDefaults(): void
    {
        $container = new MemoryContainer();
        (new NormalizerServiceProvider())->register($container);
        $engine = $container->get(NormalizerEngine::class);

        self::assertInstanceOf(NormalizerEngine::class, $engine);
        self::assertTrue($engine->configuration->trackChanges);
        self::assertSame(['a' => '1'], $engine->normalize(['a' => 1], ['a' => ['int_to_string']])->converted);
    }

    /**
     * @return iterable<string, array{string, mixed, string}>
     */
    public static function wrongBindings(): iterable
    {
        yield 'a registry that is not one' => [RuleRegistry::class, new stdClass(), NormalizerEngine::class];
        yield 'an engine that is not one' => [NormalizerEngine::class, 'engine', AttributeNormalizer::class];
        yield 'an inspector that is not one' => [PropertyInspector::class, [], AttributeNormalizer::class];
        yield 'an applier that is not one' => [PropertyChangeApplier::class, null, AttributeNormalizer::class];
    }

    #[Test]
    #[DataProvider('wrongBindings')]
    #[Group('fail-closed')]
    public function aWrongBindingIsTheApplicationsMistake(string $id, mixed $service, string $requested): void
    {
        $container = new MemoryContainer();
        (new NormalizerServiceProvider())->register($container);
        $container->instance(PropertyInspector::class, new ReflectionInspector());
        $container->instance(PropertyChangeApplier::class, new ReflectionApplier());
        $container->instance($id, $service);

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('[NRM_3620] The container resolves "' . str_replace('\\', '\\\\', $id) . '" to ' . get_debug_type($service) . ', which is not an instance of it.');

        $container->get($requested);
    }
}
