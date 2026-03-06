<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use KaririCode\Normalizer\Attribute\Normalize;
use KaririCode\PropertyInspector\AttributeAnalyzer;
use KaririCode\PropertyInspector\Utility\PropertyInspector;

/**
 * Normalizes DTO properties decorated with #[Normalize].
 *
 * Uses kariricode/property-inspector for reflection caching and
 * attribute scanning — eliminates manual ReflectionClass loops.
 *
 * normalize(): reads property values → engine normalize → returns array.
 * denormalize(): reads array data → engine denormalize → writes to object.
 *
 * @package KaririCode\Normalizer\Core
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @since   3.2.0 ARFA 1.3
 */
final readonly class AttributeNormalizer
{
    private PropertyInspector $inspector;

    public function __construct(private NormalizerEngine $engine)
    {
        $this->inspector = new PropertyInspector(
            new AttributeAnalyzer(Normalize::class),
        );
    }

    /**
     * Normalize object→array via #[Normalize] attributes.
     *
     * @return array<string, mixed>
     */
    public function normalize(object $object, ?string $format = null): array
    {
        $handler = new NormalizeAttributeHandler();

        /** @var NormalizeAttributeHandler $handler */
        $handler = $this->inspector->inspect($object, $handler);

        /** @var array<string, list<string|\KaririCode\Normalizer\Contract\NormalizationRule|array{0: string|\KaririCode\Normalizer\Contract\NormalizationRule, 1: array<string,mixed>}>> $fieldRules */
        $fieldRules = $handler->getFieldRules();

        $result = $this->engine->normalize(
            $handler->getProcessedPropertyValues(),
            $fieldRules,
            $format,
        );

        return $result->getNormalizedData();
    }

    /**
     * Denormalize array→object via #[Normalize] attributes.
     *
     * @template T of object
     * @param array<string, mixed> $data
     * @param class-string<T> $class
     * @return T
     */
    public function denormalize(array $data, string $class, ?string $format = null): object
    {
        // For denormalize we need rules from the class, not an instance;
        // scan a temporary empty instance to read the attribute metadata.
        $ref = new \ReflectionClass($class);
        /** @var T $proto */
        $proto = $ref->newInstanceWithoutConstructor();

        $handler = new NormalizeAttributeHandler();

        /** @var NormalizeAttributeHandler $handler */
        $handler = $this->inspector->inspect($proto, $handler);

        /** @var array<string, list<string|\KaririCode\Normalizer\Contract\NormalizationRule|array<int, mixed>>> $denormFieldRules */
        $denormFieldRules = $handler->getFieldRules();
        $result = $this->engine->denormalize($data, $denormFieldRules, $format);

        $object = $ref->newInstanceWithoutConstructor();
        $handler->setProcessedValues($result->getNormalizedData());
        $handler->applyChanges($object);

        /** @var T $object */
        return $object;
    }
}
