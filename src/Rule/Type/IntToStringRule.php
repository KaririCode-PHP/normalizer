<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Rule\Type;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

/** normalize: int→string. denormalize: numeric string→int.
 * @package  KaririCode\Normalizer\Rule\Type
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class IntToStringRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        return \is_int($value) ? (string) $value : $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        return \is_string($value) && ctype_digit(ltrim($value, '-')) ? (int) $value : $value;
    }

    #[\Override]
    public function supportsNormalization(mixed $value, NormalizationContext $context): bool
    {
        return \is_int($value);
    }

    #[\Override]
    public function supportsDenormalization(mixed $data, string $type, NormalizationContext $context): bool
    {
        return $type === 'int';
    }

    #[\Override]
    public function getName(): string
    {
        return 'type.int_to_string';
    }
}
