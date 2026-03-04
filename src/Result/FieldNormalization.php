<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Result;

final readonly class FieldNormalization
{
    public function __construct(
        public string $field,
        public string $ruleName,
        public mixed $before,
        public mixed $after,
    ) {}

    public function wasNormalized(): bool { return $this->before !== $this->after; }
}
