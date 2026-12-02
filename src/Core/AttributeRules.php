<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use KaririCode\Contract\Inspection\PropertyAttributeHandler;
use KaririCode\Normalizer\Attribute\Normalize;

// ── Core: AttributeRules ─────────────────────────────────────────────
// Collects #[Normalize] attributes from an inspected object.
// ─────────────────────────────────────────────────────────────────────

/**
 * Receives, from a kariricode/contract PropertyInspector, every
 * #[Normalize] attribute of an object with the value of its property, and
 * turns them into the data and rule map the engine converts; a property
 * whose attribute lists no rule is carried as it is.
 *
 * Preconditions: one instance per normalized object; attributes of other
 * classes are ignored.
 *
 * Thread-safety: mutable while the inspector fills it; not shared.
 *
 * Side effects: handleAttribute() records what it receives.
 *
 * Example:
 *
 *     $rules = new AttributeRules();
 *     $inspector->inspect(object: $dto, attributeClass: Normalize::class, handler: $rules);
 *     $engine->normalize($rules->values(), $rules->fieldRules());
 *
 * References: kariricode/contract ADR-007 (Inspection); ADR-003.
 */
final class AttributeRules implements PropertyAttributeHandler
{
    /** @var array<string, mixed> */
    private array $values = [];

    /** @var array<string, list<mixed>> */
    private array $rules = [];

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
