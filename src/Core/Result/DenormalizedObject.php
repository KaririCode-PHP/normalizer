<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Result;

// ── Result: DenormalizedObject ───────────────────────────────────────
// A copy of a target object filled from plain data, with its result.
// ─────────────────────────────────────────────────────────────────────

/**
 * Returns what AttributeNormalizer::denormalize() produced: a copy of
 * the target whose #[Normalize] properties hold the denormalized values
 * the data had for them (the target itself when the data set nothing),
 * and the NormalizationResult of the denormalization.
 *
 * Preconditions: built by AttributeNormalizer.
 *
 * Thread-safety: immutable; the object is whatever the change applier
 * returned.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\Inspection\PropertyAttributeHandler;
 * use KaririCode\Contract\Inspection\PropertyChangeApplier;
 * use KaririCode\Contract\Inspection\PropertyInspector;
 * use KaririCode\Normalizer\Attribute\Normalize;
 * use KaririCode\Normalizer\Core\AttributeNormalizer;
 * use KaririCode\Normalizer\Core\NormalizerEngine;
 *
 * $inspector = new class implements PropertyInspector {
 *     public function inspect(object $object, string $attributeClass, PropertyAttributeHandler $handler): void
 *     {
 *         foreach (new ReflectionObject($object)->getProperties() as $property) {
 *             foreach ($property->getAttributes($attributeClass) as $attribute) {
 *                 $value = $property->getValue($object);
 *                 $handler->handleAttribute($property->getName(), $attribute->newInstance(), $value);
 *             }
 *         }
 *     }
 * };
 *
 * $applier = new class implements PropertyChangeApplier {
 *     public function applyChanges(object $object, array $changes): object
 *     {
 *         $copy = clone $object;
 *         foreach ($changes as $property => $value) {
 *             $copy->$property = $value;
 *         }
 *
 *         return $copy;
 *     }
 * };
 *
 * $order = new class {
 *     #[Normalize('int_to_string')]
 *     public int $quantity = 0;
 * };
 *
 * $normalizer = new AttributeNormalizer(new NormalizerEngine(), $inspector, $applier);
 * $denormalized = $normalizer->denormalize(['quantity' => '3'], $order);
 *
 * assert($denormalized->object->quantity === 3 && $order->quantity === 0);
 * assert($denormalized->result->changedFields() === ['quantity']);
 * ```
 *
 * References: ADR-003.
 *
 * @api
 */
final readonly class DenormalizedObject
{
    public function __construct(
        public object $object,
        public NormalizationResult $result,
    ) {}
}
