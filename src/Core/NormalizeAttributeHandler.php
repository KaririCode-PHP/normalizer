<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use KaririCode\Normalizer\Attribute\Normalize;
use KaririCode\PropertyInspector\Contract\PropertyAttributeHandler;
use KaririCode\PropertyInspector\Contract\PropertyChangeApplier;
use KaririCode\PropertyInspector\Utility\PropertyAccessor;

/**
 * Collects #[Normalize] rule definitions from each property
 * and optionally writes normalized values back to the object.
 *
 * @package KaririCode\Normalizer\Core
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @since   3.2.0 ARFA 1.3
 */
final class NormalizeAttributeHandler implements PropertyAttributeHandler, PropertyChangeApplier
{
    /** @var array<string, mixed> */
    private array $data = [];

    /** @var array<string, list<mixed>> */
    private array $fieldRules = [];

    /** @var array<string, mixed> */
    private array $processedValues = [];

    /** @phpstan-ignore property.onlyWritten */
    private ?object $target = null;

    #[\Override]
    public function handleAttribute(string $propertyName, object $attribute, mixed $value): mixed
    {
        if (! $attribute instanceof Normalize) {
            return null;
        }

        $this->data[$propertyName] = $value;

        if (! isset($this->fieldRules[$propertyName])) {
            $this->fieldRules[$propertyName] = [];
        }

        $this->fieldRules[$propertyName] = [
            ...$this->fieldRules[$propertyName],
            ...$attribute->rules,
        ];

        return null;
    }

    #[\Override]
    public function getProcessedPropertyValues(): array
    {
        return $this->data;
    }

    #[\Override]
    public function getProcessingResultMessages(): array
    {
        return [];
    }

    #[\Override]
    public function getProcessingResultErrors(): array
    {
        return [];
    }

    /** @return array<string, list<mixed>> */
    public function getFieldRules(): array
    {
        return $this->fieldRules;
    }

    /** Set the target object for applyChanges(). */
    public function withTarget(object $target): static
    {
        $clone = clone $this;
        $clone->target = $target;

        return $clone;
    }

    /** @param array<string, mixed> $values */
    public function setProcessedValues(array $values): void
    {
        $this->processedValues = $values;
    }

    #[\Override]
    public function applyChanges(object $object): void
    {
        foreach ($this->processedValues as $property => $value) {
            try {
                new PropertyAccessor($object, $property)->setValue($value);
            } catch (\ReflectionException) {
                // Property doesn't exist on target object — skip
            }
        }
    }
}
