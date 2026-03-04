<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use KaririCode\Normalizer\Attribute\Normalize;
use KaririCode\Normalizer\Result\NormalizationResult;

/**
 * Normalizes DTO properties decorated with #[Normalize].
 *
 * normalize(): reads property values → engine normalize → returns array.
 * denormalize(): reads array data → engine denormalize → writes to object.
 */
final readonly class AttributeNormalizer
{
    public function __construct(private NormalizerEngine $engine) {}

    /** Normalize object→array via attributes. */
    public function normalize(object $object, ?string $format = null): array
    {
        $ref = new \ReflectionClass($object);
        $data = [];
        $fieldRules = [];

        foreach ($ref->getProperties() as $property) {
            $attributes = $property->getAttributes(Normalize::class);
            if ($attributes === []) { continue; }

            $field = $property->getName();
            try { $data[$field] = $property->getValue($object); } catch (\Error) { $data[$field] = null; }

            $rules = [];
            foreach ($attributes as $attr) {
                /** @var Normalize $normalize */
                $normalize = $attr->newInstance();
                $rules = [...$rules, ...$normalize->rules];
            }
            $fieldRules[$field] = $rules;
        }

        $result = $this->engine->normalize($data, $fieldRules, $format);
        return $result->getNormalizedData();
    }

    /**
     * Denormalize array→object via attributes.
     *
     * @template T of object
     * @param array<string, mixed> $data
     * @param class-string<T> $class
     * @return T
     */
    public function denormalize(array $data, string $class, ?string $format = null): object
    {
        $ref = new \ReflectionClass($class);
        $object = $ref->newInstanceWithoutConstructor();
        $fieldRules = [];

        foreach ($ref->getProperties() as $property) {
            $attributes = $property->getAttributes(Normalize::class);
            if ($attributes === []) { continue; }

            $rules = [];
            foreach ($attributes as $attr) {
                $normalize = $attr->newInstance();
                $rules = [...$rules, ...$normalize->rules];
            }
            $fieldRules[$property->getName()] = $rules;
        }

        $result = $this->engine->denormalize($data, $fieldRules, $format);

        foreach ($result->getNormalizedData() as $field => $value) {
            if ($ref->hasProperty($field)) {
                $ref->getProperty($field)->setValue($object, $value);
            }
        }

        return $object;
    }
}
