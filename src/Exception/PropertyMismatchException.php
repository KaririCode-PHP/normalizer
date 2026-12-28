<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Exception;

use KaririCode\Exception\ErrorCode;
use KaririCode\Exception\ValidationException as ValidationBase;
use Throwable;

// ── Exception: PropertyMismatchException ─────────────────────────────
// A denormalized value does not fit its property (code 3630).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a value that denormalization left in a type the target
 * property cannot hold, such as a date string a rule could not read for
 * a DateTimeImmutable property: the data breaks the DTO's types, so
 * corrected data succeeds. The message names the property and the
 * value's type, never the value.
 *
 * Preconditions: built only through the named constructor.
 *
 * Thread-safety: an exception, created per failure.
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
 * use KaririCode\Normalizer\Exception\PropertyMismatchException;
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
 *     #[Normalize('datetime')]
 *     public ?DateTimeImmutable $paidAt = null;
 * };
 * $normalizer = new AttributeNormalizer(new NormalizerEngine(), $inspector, $applier);
 *
 * try {
 *     $normalizer->denormalize(['paidAt' => 'yesterday'], $order);
 * } catch (PropertyMismatchException $e) {
 *     $type = $e->givenType;   // the rule could not read the text, so it stayed a string
 * }
 *
 * assert(isset($type));
 * assert($type === 'string');
 * ```
 *
 * References: ADR-003; ADR-004.
 *
 * @api
 */
final class PropertyMismatchException extends ValidationBase implements NormalizerException
{
    /** The property, as Class::$name, the value does not fit. */
    public private(set) string $property = '';

    /** The debug type of the value. */
    public private(set) string $givenType = '';

    /**
     * @deprecated 4.1.0 Private in 5.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-009).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    /**
     * @param string $property the property as Class::$name
     */
    public static function doesNotFit(string $property, string $type, ?Throwable $previous = null): self
    {
        $mismatch = new self(errorCode: NormalizerCode::PropertyMismatch, message: 'The denormalized value of ' . self::quote($property) . " does not fit it ({$type} given).", previous: $previous);
        $mismatch->property = $property;
        $mismatch->givenType = $type;

        return $mismatch;
    }
}
