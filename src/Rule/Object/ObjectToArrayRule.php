<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Rule\Object;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

/**
 * Converts stdClass or objects with public properties to associative arrays.
 *
 * Parameters: deep (bool, default true).
 * @package  KaririCode\Normalizer\Rule\Object
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class ObjectToArrayRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        if (! \is_object($value)) {
            return $value;
        }

        $deep = (bool) $context->getParameter('deep', true);

        if ($value instanceof \stdClass) {
            $array = (array) $value;

            return $deep ? $this->deepConvert($array) : $array;
        }

        $ref = new \ReflectionClass($value);
        $array = [];
        foreach ($ref->getProperties(\ReflectionProperty::IS_PUBLIC) as $prop) {
            $array[$prop->getName()] = $prop->getValue($value);
        }

        return $deep ? $this->deepConvert($array) : $array;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        return $value; // Denormalization handled by ObjectHydrator or manually
    }

    #[\Override]
    public function supportsNormalization(mixed $value, NormalizationContext $context): bool
    {
        return \is_object($value);
    }

    #[\Override]
    public function supportsDenormalization(mixed $data, string $type, NormalizationContext $context): bool
    {
        return false;
    }

    #[\Override]
    public function getName(): string
    {
        return 'object.to_array';
    }

    /**
     * @param array<string, mixed> $array
     * @return array<string, mixed>
     */
    private function deepConvert(array $array): array
    {
        foreach ($array as $key => $val) {
            if (\is_object($val)) {
                /** @var array<string, mixed> $cast */
                $cast = (array) $val;
                $array[$key] = $cast;
            }
            if (\is_array($val)) {
                /** @var array<string, mixed> $nested */
                $nested = $val;
                $array[$key] = $this->deepConvert($nested);
            }
        }

        return $array;
    }
}
