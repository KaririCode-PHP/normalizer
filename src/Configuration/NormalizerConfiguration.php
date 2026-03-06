<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Configuration;

/**
 * @package  KaririCode\Normalizer\Configuration
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.2.0 ARFA 1.3
 */
final readonly class NormalizerConfiguration
{
    public function __construct(
        public int $maxDepth = 10,
        public bool $skipNullValues = false,
        public bool $preserveKeys = true,
    ) {
    }
}
