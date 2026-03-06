<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Rule\Type;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

/** Replaces null with a configurable default. Parameters: default (mixed, '').
 * @package  KaririCode\Normalizer\Rule\Type
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class NullToDefaultRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        return $value === null ? $context->getParameter('default', '') : $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        $default = $context->getParameter('default', '');

        return $value === $default ? null : $value;
    }

    #[\Override]
    public function supportsNormalization(mixed $value, NormalizationContext $context): bool
    {
        return $value === null;
    }

    #[\Override]
    public function supportsDenormalization(mixed $data, string $type, NormalizationContext $context): bool
    {
        return true;
    }

    #[\Override]
    public function getName(): string
    {
        return 'type.null_to_default';
    }
}
