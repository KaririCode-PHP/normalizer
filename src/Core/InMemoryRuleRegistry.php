<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use KaririCode\Normalizer\Contract\RuleRegistry;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Exception\InvalidRuleException;
use KaririCode\Normalizer\Core\Rule\Collection\CompactRule;
use KaririCode\Normalizer\Core\Rule\Collection\SortKeysRule;
use KaririCode\Normalizer\Core\Rule\Collection\UniqueValuesRule;
use KaririCode\Normalizer\Core\Rule\Filter\BlacklistKeysRule;
use KaririCode\Normalizer\Core\Rule\Filter\DefaultValuesRule;
use KaririCode\Normalizer\Core\Rule\Filter\WhitelistKeysRule;
use KaririCode\Normalizer\Core\Rule\Format\CamelCaseKeysRule;
use KaririCode\Normalizer\Core\Rule\Format\PrefixKeysRule;
use KaririCode\Normalizer\Core\Rule\Format\SnakeCaseKeysRule;
use KaririCode\Normalizer\Core\Rule\Object\DateTimeRule;
use KaririCode\Normalizer\Core\Rule\Object\EnumRule;
use KaririCode\Normalizer\Core\Rule\Object\ObjectToArrayRule;
use KaririCode\Normalizer\Core\Rule\Object\UuidRule;
use KaririCode\Normalizer\Core\Rule\Type\BoolToStringRule;
use KaririCode\Normalizer\Core\Rule\Type\FloatToStringRule;
use KaririCode\Normalizer\Core\Rule\Type\IntToStringRule;
use KaririCode\Normalizer\Core\Rule\Type\NullToDefaultRule;

// ── Core: InMemoryRuleRegistry ───────────────────────────────────────
// The RuleRegistry the engine uses unless given another.
// ─────────────────────────────────────────────────────────────────────

/**
 * Keeps rules by alias in memory. withDefaults() registers the 17
 * built-in rules; applications add their own under aliases of their
 * choice.
 *
 * Preconditions: an alias is a non-empty string, registered once.
 *
 * Thread-safety: register before sharing; resolution only reads.
 *
 * Side effects: register() adds to the registry.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Normalizer\Core\InMemoryRuleRegistry;
 * use KaririCode\Normalizer\Core\NormalizerEngine;
 *
 * $registry = InMemoryRuleRegistry::withDefaults();
 * $registry->register('number_to_text', $registry->resolve('int_to_string'));
 *
 * $engine = new NormalizerEngine($registry);
 * $result = $engine->normalize(['number' => 4211], ['number' => ['number_to_text']]);
 *
 * assert($result->get('number') === '4211');
 * ```
 *
 * References: ADR-001; SPEC-002.
 *
 * @api
 */
final class InMemoryRuleRegistry implements RuleRegistry
{
    /** @var array<string, NormalizationRule> */
    private array $rules = [];

    public static function withDefaults(): self
    {
        $registry = new self();

        foreach (self::defaults() as $alias => $rule) {
            $registry->register($alias, $rule);
        }

        return $registry;
    }

    #[\Override]
    public function register(string $alias, NormalizationRule $rule): void
    {
        if ($alias === '') {
            throw InvalidRuleException::emptyAlias();
        }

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

    /**
     * @return array<string, NormalizationRule>
     */
    private static function defaults(): array
    {
        return [
            'datetime' => new DateTimeRule(),
            'enum' => new EnumRule(),
            'object_to_array' => new ObjectToArrayRule(),
            'uuid' => new UuidRule(),
            'bool_to_string' => new BoolToStringRule(),
            'int_to_string' => new IntToStringRule(),
            'float_to_string' => new FloatToStringRule(),
            'null_to_default' => new NullToDefaultRule(),
            'sort_keys' => new SortKeysRule(),
            'unique_values' => new UniqueValuesRule(),
            'compact' => new CompactRule(),
            'snake_case_keys' => new SnakeCaseKeysRule(),
            'camel_case_keys' => new CamelCaseKeysRule(),
            'prefix_keys' => new PrefixKeysRule(),
            'whitelist_keys' => new WhitelistKeysRule(),
            'blacklist_keys' => new BlacklistKeysRule(),
            'default_values' => new DefaultValuesRule(),
        ];
    }
}
