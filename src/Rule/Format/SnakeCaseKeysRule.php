<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Rule\Format;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

/** Converts array keys from camelCase to snake_case.
 * @package  KaririCode\Normalizer\Rule\Format
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class SnakeCaseKeysRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        if (! \is_array($value)) {
            return $value;
        }
        $result = [];
        foreach ($value as $key => $val) {
            $newKey = \is_string($key) ? $this->toSnakeCase($key) : $key;
            $result[$newKey] = $val;
        }

        return $result;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        if (! \is_array($value)) {
            return $value;
        }
        $result = [];
        foreach ($value as $key => $val) {
            $newKey = \is_string($key) ? $this->toCamelCase($key) : $key;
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
        return 'format.snake_case_keys';
    }

    private function toSnakeCase(string $key): string
    {
        $result = preg_replace('/[A-Z]/', '_$0', $key) ?? $key;

        return ltrim(strtolower($result), '_');
    }

    private function toCamelCase(string $key): string
    {
        return lcfirst(str_replace('_', '', ucwords($key, '_')));
    }
}
