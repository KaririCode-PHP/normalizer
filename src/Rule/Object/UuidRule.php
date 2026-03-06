<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Rule\Object;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

/**
 * Ensures UUID strings are lowercased and trimmed.
 * normalize: string→lowercase string. denormalize: string→lowercase string.
 * @package  KaririCode\Normalizer\Rule\Object
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class UuidRule implements NormalizationRule
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        if (! \is_string($value)) {
            return $value;
        }
        $value = strtolower(trim($value));

        return preg_match(self::UUID_PATTERN, $value) ? $value : $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        return $this->normalize($value, $context);
    }

    #[\Override]
    public function supportsNormalization(mixed $value, NormalizationContext $context): bool
    {
        return \is_string($value);
    }

    #[\Override]
    public function supportsDenormalization(mixed $data, string $type, NormalizationContext $context): bool
    {
        return \is_string($data);
    }

    #[\Override]
    public function getName(): string
    {
        return 'object.uuid';
    }
}
