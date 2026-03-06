<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Result;

/**
 * @package  KaririCode\Normalizer\Result
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final class NormalizationResult
{
    /** @var list<FieldNormalization> */
    private array $normalizations = [];

    /**
     * @param array<string, mixed> $originalData
     * @param array<string, mixed> $normalizedData
     */
    public function __construct(
        private readonly array $originalData,
        private array $normalizedData,
    ) {
    }

    /** @return array<string, mixed> */
    public function getOriginalData(): array
    {
        return $this->originalData;
    }

    /** @return array<string, mixed> */
    public function getNormalizedData(): array
    {
        return $this->normalizedData;
    }

    public function get(string $field): mixed
    {
        return $this->normalizedData[$field] ?? null;
    }

    public function wasNormalized(): bool
    {
        return $this->originalData !== $this->normalizedData;
    }

    public function isFieldNormalized(string $field): bool
    {
        if (! \array_key_exists($field, $this->originalData)) {
            return \array_key_exists($field, $this->normalizedData);
        }

        return ($this->originalData[$field] ?? null) !== ($this->normalizedData[$field] ?? null);
    }

    /** @return list<string> */
    public function normalizedFields(): array
    {
        return array_values(array_filter(
            array_keys($this->normalizedData),
            fn (string $f): bool => $this->isFieldNormalized($f),
        ));
    }

    public function addNormalization(FieldNormalization $normalization): void
    {
        $this->normalizations[] = $normalization;
    }

    public function setNormalizedValue(string $field, mixed $value): void
    {
        $this->normalizedData[$field] = $value;
    }

    /** @return list<FieldNormalization> */
    public function getNormalizations(): array
    {
        return $this->normalizations;
    }

    /** @return list<FieldNormalization> */
    public function normalizationsFor(string $field): array
    {
        return array_values(array_filter(
            $this->normalizations,
            static fn (FieldNormalization $n): bool => $n->field === $field,
        ));
    }

    public function normalizationCount(): int
    {
        return \count(array_filter(
            $this->normalizations,
            static fn (FieldNormalization $n): bool => $n->wasNormalized(),
        ));
    }

    public function merge(self $other): self
    {
        $merged = new self(
            [...$this->originalData, ...$other->originalData],
            [...$this->normalizedData, ...$other->normalizedData],
        );
        foreach ([...$this->normalizations, ...$other->normalizations] as $n) {
            $merged->addNormalization($n);
        }

        return $merged;
    }
}
