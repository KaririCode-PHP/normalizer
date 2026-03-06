<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Rule\Filter;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

/** Keeps only specified keys. Parameters: keys (list<string>).
 * @package  KaririCode\Normalizer\Rule\Filter
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class WhitelistKeysRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        if (! \is_array($value)) {
            return $value;
        }
        /** @var list<string> $keys */
        $keys = $context->getParameter('keys', []);

        return array_intersect_key($value, array_flip($keys));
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
        return 'filter.whitelist_keys';
    }
}
