<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Rule\Type;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

/**
 * normalize: bool→"true"/"false". denormalize: "true"/"false"→bool.
 * Parameters: true_value (string, 'true'), false_value (string, 'false').
 * @package  KaririCode\Normalizer\Rule\Type
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class BoolToStringRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        if (! \is_bool($value)) {
            return $value;
        }
        /** @var string $trueVal */
        $trueVal = $context->getParameter('true_value', 'true');
        /** @var string $falseVal */
        $falseVal = $context->getParameter('false_value', 'false');

        return $value ? $trueVal : $falseVal;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        if (! \is_string($value)) {
            return $value;
        }
        /** @var string $trueVal */
        $trueVal = $context->getParameter('true_value', 'true');
        /** @var string $falseVal */
        $falseVal = $context->getParameter('false_value', 'false');
        if (strtolower($value) === strtolower($trueVal)) {
            return true;
        }
        if (strtolower($value) === strtolower($falseVal)) {
            return false;
        }

        return $value;
    }

    #[\Override]
    public function supportsNormalization(mixed $value, NormalizationContext $context): bool
    {
        return \is_bool($value);
    }

    #[\Override]
    public function supportsDenormalization(mixed $data, string $type, NormalizationContext $context): bool
    {
        return $type === 'bool';
    }

    #[\Override]
    public function getName(): string
    {
        return 'type.bool_to_string';
    }
}
