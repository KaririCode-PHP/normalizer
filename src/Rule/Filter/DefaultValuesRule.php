<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Rule\Filter;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

/** Fills missing keys with default values. Parameters: defaults (array<string, mixed>).
 * @package  KaririCode\Normalizer\Rule\Filter
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class DefaultValuesRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        return $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        if (! \is_array($value)) {
            return $value;
        }
        $defaults = (array) $context->getParameter('defaults', []);

        return array_merge($defaults, $value);
    }

    #[\Override]
    public function supportsNormalization(mixed $value, NormalizationContext $context): bool
    {
        return false;
    }

    #[\Override]
    public function supportsDenormalization(mixed $data, string $type, NormalizationContext $context): bool
    {
        return \is_array($data);
    }

    #[\Override]
    public function getName(): string
    {
        return 'filter.default_values';
    }
}
