<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Contract;

/**
 * @package  KaririCode\Normalizer\Contract
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
interface RuleRegistry
{
    public function register(string $alias, NormalizationRule $rule): void;

    public function resolve(string $alias): NormalizationRule;

    public function has(string $alias): bool;

    /** @return list<string> */
    public function aliases(): array;
}
