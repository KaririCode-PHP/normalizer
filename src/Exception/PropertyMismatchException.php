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
 *     throw PropertyMismatchException::doesNotFit(property: Report::class . '::$createdAt', type: 'string');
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
