<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Rule\Type;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

/** Parameters: precision (int, default 2).
 * @package  KaririCode\Normalizer\Rule\Type
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class FloatToStringRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        if (! \is_float($value)) {
            return $value;
        }
        /** @var int $precision */
        $precision = $context->getParameter('precision', 2);

        return number_format($value, $precision, '.', '');
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        return \is_string($value) && is_numeric($value) ? (float) $value : $value;
    }

    #[\Override]
    public function supportsNormalization(mixed $value, NormalizationContext $context): bool
    {
        return \is_float($value);
    }

    #[\Override]
    public function supportsDenormalization(mixed $data, string $type, NormalizationContext $context): bool
    {
        return $type === 'float';
    }

    #[\Override]
    public function getName(): string
    {
        return 'type.float_to_string';
    }
}
