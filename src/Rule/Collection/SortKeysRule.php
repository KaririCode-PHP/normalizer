<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Rule\Collection;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

/** Sorts array keys alphabetically for deterministic output.
 * @package  KaririCode\Normalizer\Rule\Collection
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class SortKeysRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        if (! \is_array($value)) {
            return $value;
        }
        ksort($value);

        return $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        return $value;
    }

    #[\Override]
    public function supportsNormalization(mixed $value, NormalizationContext $context): bool
    {
        return \is_array($value);
    }

    #[\Override]
    public function supportsDenormalization(mixed $data, string $type, NormalizationContext $context): bool
    {
        return false;
    }

    #[\Override]
    public function getName(): string
    {
        return 'collection.sort_keys';
    }
}
