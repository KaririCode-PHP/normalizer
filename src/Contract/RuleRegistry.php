<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Contract;

interface RuleRegistry
{
    public function register(string $alias, NormalizationRule $rule): void;
    public function resolve(string $alias): NormalizationRule;
    public function has(string $alias): bool;
    /** @return list<string> */
    public function aliases(): array;
}
