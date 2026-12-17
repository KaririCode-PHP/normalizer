<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use KaririCode\Contract\Exception\Runtime;
use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Normalizer\Attribute\Normalize;
use KaririCode\Normalizer\Exception\InvalidAttributeException;
use KaririCode\Normalizer\Exception\PropertyMismatchException;
use KaririCode\Normalizer\Core\Result\DenormalizedObject;
use KaririCode\Normalizer\Core\Result\NormalizationResult;
use ReflectionProperty;

// ── Core: AttributeNormalizer ────────────────────────────────────────
// Normalizes an object by its #[Normalize] properties and fills copies back.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads an object's #[Normalize] properties through a kariricode/contract
 * PropertyInspector and normalizes their values with the engine into an
 * array keyed by property name; denormalize() reads the target's
 * declarations from its class (AttributeRules::of(), so its typed
 * properties may be uninitialized), runs their rules backwards over an
 * array and writes the values into a copy of the target through a
 * PropertyChangeApplier, so readonly DTOs work (kariricode/property-
 * inspector 3 implements both ports). Only declared properties are read
 * or written: other keys of the data are ignored, so data cannot set a
 * property nobody declared.
 *
 * Preconditions: the object's class declares at least one #[Normalize]
 * property (a property without rules is carried as it is), or
 * InvalidAttributeException is thrown; an object to normalize has its
 * declared properties initialized (the inspector refuses others). A denormalized value must fit its
 * property without coercion (PropertyType), or PropertyMismatchException
 * names the property and the value's type.
 *
 * Thread-safety: immutable; one AttributeRules per call.
 *
 * Side effects: none beyond the inspector's reads, the applier's copies
 * and the engine's observer.
 *
 * Example:
 *
 *     $normalizer = new AttributeNormalizer(new NormalizerEngine(), new ReflectionPropertyInspector(), new ReflectionChangeApplier());
 *     $plain = $normalizer->normalize($report)->converted;                 // dates as text, enums as values
 *     $report = $normalizer->denormalize(data: $plain, target: new Report())->object;
 *
 * References: kariricode/property-inspector ADR-006 and ADR-008; ADR-003.
 *
 * @api
 */
final readonly class AttributeNormalizer
{
    public function __construct(
        private NormalizerEngine $engine,
        private PropertyInspector $inspector,
        private PropertyChangeApplier $applier,
    ) {}

    public function normalize(object $object): NormalizationResult
    {
        $rules = $this->inspect($object);

        return $this->engine->normalize($rules->values(), $rules->fieldRules());
    }

    /**
     * @param array<array-key, mixed> $data plain values by property name
     */
    public function denormalize(array $data, object $target): DenormalizedObject
    {
        $fieldRules = self::declared(rules: AttributeRules::of($target), class: $target::class)->fieldRules();
        $result = $this->engine->denormalize(array_intersect_key($data, $fieldRules), $fieldRules);
        $copy = $target;

        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($result->converted as $property => $value) {
            $copy = $this->write(target: $copy, property: (string) $property, value: $value);
        }

        return new DenormalizedObject(object: $copy, result: $result);
    }

    private function inspect(object $object): AttributeRules
    {
        $rules = new AttributeRules();
        $this->inspector->inspect(object: $object, attributeClass: Normalize::class, handler: $rules);

        return self::declared(rules: $rules, class: $object::class);
    }

    private static function declared(AttributeRules $rules, string $class): AttributeRules
    {
        return $rules->declared() ? $rules : throw InvalidAttributeException::undeclared($class);
    }

    private function write(object $target, string $property, mixed $value): object
    {
        $name = $target::class . '::$' . $property;

        if (!PropertyType::fits(new ReflectionProperty($target, $property), $value)) {
            throw PropertyMismatchException::doesNotFit(property: $name, type: get_debug_type($value));
        }

        try {
            return $this->applier->applyChanges($target, [$property => $value]);
        } catch (Runtime $rejected) {
            throw PropertyMismatchException::doesNotFit(property: $name, type: get_debug_type($value), previous: $rejected);
        }
    }
}
