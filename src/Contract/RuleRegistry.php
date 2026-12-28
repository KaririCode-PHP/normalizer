<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Contract;

// ── Contract: RuleRegistry ───────────────────────────────────────────
// Rules by alias, so definitions can name them.
// ─────────────────────────────────────────────────────────────────────

/**
 * Maps the aliases rule definitions use ('datetime', 'snake_case_keys')
 * to rule instances. Registration is part of setting the engine up; resolving
 * happens on every normalization.
 *
 * Preconditions: an alias is registered once.
 *
 * Thread-safety: implementations decide; register before sharing.
 *
 * Side effects: register() changes the registry.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Normalizer\Core\InMemoryRuleRegistry;
 *
 * $registry = InMemoryRuleRegistry::withDefaults();   // the shipped RuleRegistry
 *
 * assert($registry->has('snake_case_keys'));
 * assert($registry->resolve('datetime')->name() === 'object.datetime');
 * ```
 *
 * References: ADR-001; SPEC-002.
 *
 * @api
 */
interface RuleRegistry
{
    public function register(string $alias, NormalizationRule $rule): void;

    public function resolve(string $alias): NormalizationRule;

    public function has(string $alias): bool;

    /**
     * @return list<string>
     */
    public function aliases(): array;
}
