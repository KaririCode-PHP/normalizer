<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidAttributeException ─────────────────────────────
// An object given to AttributeNormalizer declares nothing (code 3631).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports an object whose class declares no #[Normalize] property, so
 * AttributeNormalizer has nothing to read or write: usually a DTO whose
 * attributes were forgotten, or the wrong object passed in.
 *
 * Preconditions: built only through the named constructor.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     throw InvalidAttributeException::undeclared(Report::class);
 *
 * References: ADR-003; ADR-004.
 *
 * @api
 */
final class InvalidAttributeException extends ConfigurationBase implements NormalizerException
{
    public static function undeclared(string $class): self
    {
        return new self(NormalizerCode::InvalidAttribute, self::quote($class) . ' declares no #[Normalize] property, so there is nothing to normalize or fill.');
    }
}
