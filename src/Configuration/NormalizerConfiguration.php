<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Configuration;

final readonly class NormalizerConfiguration
{
    public function __construct(
        public int $maxDepth = 10,
        public bool $skipNullValues = false,
        public bool $preserveKeys = true,
    ) {}
}
