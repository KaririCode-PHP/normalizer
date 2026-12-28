<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Provider;

use Closure;
use KaririCode\Contract\DI\BindableContainer;
use KaririCode\Contract\DI\ServiceProvider;
use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Normalizer\Configuration\NormalizerConfiguration;
use KaririCode\Normalizer\Contract\RuleRegistry;
use KaririCode\Normalizer\Core\AttributeNormalizer;
use KaririCode\Normalizer\Core\InMemoryRuleRegistry;
use KaririCode\Normalizer\Core\NormalizerEngine;
use KaririCode\Normalizer\Exception\ConfigurationException;

// ── Provider: NormalizerServiceProvider ──────────────────────────────
// Registers the normalizer in a kariricode/contract container.
// ─────────────────────────────────────────────────────────────────────

/**
 * Binds, as singletons, the rule registry with the built-in rules, the
 * engine and the AttributeNormalizer. The AttributeNormalizer takes the
 * PropertyInspector and the PropertyChangeApplier the container holds,
 * so bind them (kariricode/property-inspector's implementations) before
 * resolving it.
 *
 * Preconditions: services are resolved after register(); a binding that
 * resolves to the wrong type throws ConfigurationException.
 *
 * Thread-safety: immutable; the container owns the instances.
 *
 * Side effects: register() adds bindings to the container.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\DI\BindableContainer;
 * use KaririCode\Normalizer\Core\AttributeNormalizer;
 * use KaririCode\Normalizer\Core\NormalizerEngine;
 * use KaririCode\Normalizer\Provider\NormalizerServiceProvider;
 *
 * $container = new class implements BindableContainer {
 *     private array $entries = [];
 *
 *     public function get(string $id): mixed
 *     {
 *         $entry = $this->entries[$id];
 *
 *         return $entry instanceof Closure ? $entry() : $entry;
 *     }
 *
 *     public function has(string $id): bool
 *     {
 *         return isset($this->entries[$id]);
 *     }
 *
 *     public function bind(string $abstract, callable|string|null $concrete, bool $singleton = false): void
 *     {
 *         $this->entries[$abstract] = $concrete;   // builds anew each time, unlike a real container
 *     }
 *
 *     public function instance(string $abstract, mixed $value): void
 *     {
 *         $this->entries[$abstract] = $value;
 *     }
 * };
 *
 * new NormalizerServiceProvider()->register($container);
 *
 * assert($container->has(AttributeNormalizer::class));
 * assert($container->get(NormalizerEngine::class)->registry->has('datetime'));
 * ```
 *
 * References: kariricode/contract DI\ServiceProvider; ADR-006.
 *
 * @api
 */
final readonly class NormalizerServiceProvider implements ServiceProvider
{
    public function __construct(
        private NormalizerConfiguration $configuration = new NormalizerConfiguration(),
        private ?Closure $observer = null,
    ) {}

    #[\Override]
    public function register(BindableContainer $container): void
    {
        $container->bind(abstract: RuleRegistry::class, concrete: static fn(): RuleRegistry => InMemoryRuleRegistry::withDefaults(), singleton: true);
        $container->bind(abstract: NormalizerEngine::class, concrete: fn(): NormalizerEngine => new NormalizerEngine(
            registry: self::service($container, RuleRegistry::class),
            configuration: $this->configuration,
            observer: $this->observer,
        ), singleton: true);
        $container->bind(abstract: AttributeNormalizer::class, concrete: static fn(): AttributeNormalizer => new AttributeNormalizer(
            engine: self::service($container, NormalizerEngine::class),
            inspector: self::service($container, PropertyInspector::class),
            applier: self::service($container, PropertyChangeApplier::class),
        ), singleton: true);
    }

    #[\Override]
    public function boot(): void {}

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private static function service(BindableContainer $container, string $id): object
    {
        /** @var mixed $service Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $service = $container->get($id);

        return $service instanceof $id ? $service : throw ConfigurationException::invalidBinding(id: $id, type: get_debug_type($service));
    }
}
