<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Rule\Object;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

/**
 * Normalizes BackedEnum → scalar value, denormalizes scalar → BackedEnum.
 *
 * Parameters: enum_class (string, required for denormalization).
 * @package  KaririCode\Normalizer\Rule\Object
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class EnumRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        return $value instanceof \BackedEnum ? $value->value : $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        /** @var string $class */
        $class = $context->getParameter('enum_class', $context->getTargetType() ?? '');
        if ($class === '' || ! is_a($class, \BackedEnum::class, true)) {
            return $value;
        }

        if (! \is_int($value) && ! \is_string($value)) {
            return $value;
        }

        try {
            return $class::from($value);
        } catch (\ValueError) {
            return $value;
        }
    }

    #[\Override]
    public function supportsNormalization(mixed $value, NormalizationContext $context): bool
    {
        return $value instanceof \BackedEnum;
    }

    #[\Override]
    public function supportsDenormalization(mixed $data, string $type, NormalizationContext $context): bool
    {
        return is_a($type, \BackedEnum::class, true);
    }

    #[\Override]
    public function getName(): string
    {
        return 'object.enum';
    }
}
