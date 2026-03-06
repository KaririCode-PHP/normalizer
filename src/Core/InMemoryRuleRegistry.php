<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Contract\RuleRegistry;
use KaririCode\Normalizer\Exception\InvalidRuleException;

/**
 * @package  KaririCode\Normalizer\Core
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final class InMemoryRuleRegistry implements RuleRegistry
{
    /** @var array<string, NormalizationRule> */
    private array $rules = [];

    #[\Override]
    public function register(string $alias, NormalizationRule $rule): void
    {
        if (isset($this->rules[$alias])) {
            throw InvalidRuleException::duplicateAlias($alias);
        }
        $this->rules[$alias] = $rule;
    }

    #[\Override]
    public function resolve(string $alias): NormalizationRule
    {
        return $this->rules[$alias] ?? throw InvalidRuleException::unknownAlias($alias);
    }

    #[\Override]
    public function has(string $alias): bool
    {
        return isset($this->rules[$alias]);
    }

    #[\Override]
    public function aliases(): array
    {
        return array_keys($this->rules);
    }
}
