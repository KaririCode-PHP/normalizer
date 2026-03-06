<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Rule\Format;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

/** Adds/removes prefix to array keys. Parameters: prefix (string).
 * @package  KaririCode\Normalizer\Rule\Format
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class PrefixKeysRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        if (! \is_array($value)) {
            return $value;
        }
        /** @var string $prefix */
        $prefix = $context->getParameter('prefix', '');
        if ($prefix === '') {
            return $value;
        }
        $result = [];
        foreach ($value as $key => $val) {
            $result[$prefix . $key] = $val;
        }

        return $result;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        if (! \is_array($value)) {
            return $value;
        }
        /** @var string $prefix */
        $prefix = $context->getParameter('prefix', '');
        if ($prefix === '') {
            return $value;
        }
        $len = \strlen($prefix);
        $result = [];
        foreach ($value as $key => $val) {
            $newKey = \is_string($key) && str_starts_with($key, $prefix) ? substr($key, $len) : $key;
            $result[$newKey] = $val;
        }

        return $result;
    }

    #[\Override]
    public function supportsNormalization(mixed $value, NormalizationContext $context): bool
    {
        return \is_array($value);
    }

    #[\Override]
    public function supportsDenormalization(mixed $data, string $type, NormalizationContext $context): bool
    {
        return \is_array($data);
    }

    #[\Override]
    public function getName(): string
    {
        return 'format.prefix_keys';
    }
}
