<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Result;

/**
 * @package  KaririCode\Normalizer\Result
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class FieldNormalization
{
    public function __construct(
        public string $field,
        public string $ruleName,
        public mixed $before,
        public mixed $after,
    ) {
    }

    public function wasNormalized(): bool
    {
        return $this->before !== $this->after;
    }
}
