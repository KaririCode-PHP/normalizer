<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Contract;

/**
 * Core normalization rule contract.
 *
 * Each rule converts between object properties and array entries.
 * Direction: normalize (object→array) or denormalize (array→object).
 *
 * @package KaririCode\Normalizer\Contract
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @since   3.1.0 ARFA 1.3
 */
interface NormalizationRule
{
    /** Convert a value from object representation to array-safe form. */
    public function normalize(mixed $value, NormalizationContext $context): mixed;

    /** Convert a value from array form back to object representation. */
    public function denormalize(mixed $value, NormalizationContext $context): mixed;

    /** Whether this rule can normalize the given value. */
    public function supportsNormalization(mixed $value, NormalizationContext $context): bool;

    /** Whether this rule can denormalize the given data into the target type. */
    public function supportsDenormalization(mixed $data, string $type, NormalizationContext $context): bool;

    public function getName(): string;
}
