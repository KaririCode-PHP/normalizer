<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use KaririCode\Normalizer\Contract\NormalizationContext;

final readonly class NormalizationContextImpl implements NormalizationContext
{
    private function __construct(
        private string $fieldName,
        private ?string $format,
        private array $parameters,
        private ?string $targetType,
        private int $depth,
    ) {}

    public static function create(?string $format = null): self
    {
        return new self('', $format, [], null, 0);
    }

    #[\Override]
    public function getFieldName(): string { return $this->fieldName; }
    #[\Override]
    public function getFormat(): ?string { return $this->format; }
    #[\Override]
    public function getParameter(string $key, mixed $default = null): mixed { return $this->parameters[$key] ?? $default; }
    #[\Override]
    public function getParameters(): array { return $this->parameters; }
    #[\Override]
    public function getTargetType(): ?string { return $this->targetType; }
    #[\Override]
    public function getDepth(): int { return $this->depth; }

    #[\Override]
    public function withField(string $field): static
    {
        return new self($field, $this->format, $this->parameters, $this->targetType, $this->depth);
    }

    #[\Override]
    public function withParameters(array $parameters): static
    {
        return new self($this->fieldName, $this->format, [...$this->parameters, ...$parameters], $this->targetType, $this->depth);
    }

    #[\Override]
    public function withTargetType(string $type): static
    {
        return new self($this->fieldName, $this->format, $this->parameters, $type, $this->depth);
    }

    #[\Override]
    public function withDepth(int $depth): static
    {
        return new self($this->fieldName, $this->format, $this->parameters, $this->targetType, $depth);
    }
}
