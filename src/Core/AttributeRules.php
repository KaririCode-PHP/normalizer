<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use KaririCode\Contract\Inspection\PropertyAttributeHandler;
use KaririCode\Normalizer\Attribute\Normalize;
use ReflectionAttribute;
use ReflectionClass;

// ── Core: AttributeRules ─────────────────────────────────────────────
// Collects the #[Normalize] attributes of an object or of its class.
// ─────────────────────────────────────────────────────────────────────

/**
 * Receives, from a kariricode/contract PropertyInspector, every
 * #[Normalize] attribute of an object with the value of its property, and
 * turns them into the data and rule map the engine converts; a property
 * whose attribute lists no rule is carried as it is. of() reads the
 * declarations of a target's class without values, the properties a
 * PropertyInspector would visit: a target is often an empty instance
 * whose typed properties are not initialized, which the inspector refuses
 * for annotated properties, and filling it needs the rules only.
 *
 * Preconditions: one instance per normalized object; attributes of other
 * classes are ignored.
 *
 * Thread-safety: mutable while it is filled; not shared.
 *
 * Side effects: handleAttribute() records what it receives; of() builds
 * the attributes it finds, so an attribute's constructor may throw.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Normalizer\Attribute\Normalize;
 * use KaririCode\Normalizer\Core\AttributeRules;
 *
 * $customer = new class {
 *     #[Normalize('uuid')]
 *     public string $id;
 * };
 *
 * $rules = AttributeRules::of($customer);
 *
 * assert($rules->declared());
 * assert($rules->fieldRules() === ['id' => ['uuid']]);
 * ```
 *
 * References: kariricode/contract ADR-007 (Inspection); ADR-003.
 *
 * @api
 */
final class AttributeRules implements PropertyAttributeHandler
{
    /** @var array<string, mixed> */
    private array $values = [];

    /** @var array<string, list<mixed>> */
    private array $rules = [];

    /**
     * Reads the #[Normalize] declarations of the object's class by
     * reflection: its non-static properties, whatever their visibility,
     * and the public and protected ones it inherits; values are not read.
     */
    public static function of(object $object): self
    {
        $rules = new self();

        foreach ((new ReflectionClass($object))->getProperties() as $property) {
            if ($property->isStatic()) {
                continue;
            }

            foreach ($property->getAttributes(Normalize::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                $rules->handleAttribute(propertyName: $property->getName(), attribute: $attribute->newInstance(), value: null);
            }
        }

        return $rules;
    }

    #[\Override]
    public function handleAttribute(string $propertyName, object $attribute, mixed $value): void
    {
        if ($attribute instanceof Normalize) {
            $this->values += [$propertyName => $value];
            $this->rules[$propertyName] = [...$this->rules[$propertyName] ?? [], ...$attribute->rules];
        }
    }

    public function declared(): bool
    {
        return $this->rules !== [];
    }

    /**
     * @return array<string, mixed>
     */
    public function values(): array
    {
        return $this->values;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function fieldRules(): array
    {
        return $this->rules;
    }
}
