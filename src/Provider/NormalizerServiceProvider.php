<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Provider;

use KaririCode\Normalizer\Configuration\NormalizerConfiguration;
use KaririCode\Normalizer\Core\AttributeNormalizer;
use KaririCode\Normalizer\Core\InMemoryRuleRegistry;
use KaririCode\Normalizer\Core\NormalizerEngine;
use KaririCode\Normalizer\Rule\Collection;
use KaririCode\Normalizer\Rule\Filter;
use KaririCode\Normalizer\Rule\Format;
use KaririCode\Normalizer\Rule\Object\DateTimeRule;
use KaririCode\Normalizer\Rule\Object\EnumRule;
use KaririCode\Normalizer\Rule\Object\ObjectToArrayRule;
use KaririCode\Normalizer\Rule\Object\UuidRule;
use KaririCode\Normalizer\Rule\Type;

/**
 * Registers all 17 built-in normalization rules.
 *
 * @package KaririCode\Normalizer\Provider
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @since   3.1.0 ARFA 1.3
 */
final class NormalizerServiceProvider
{
    public function createRegistry(): InMemoryRuleRegistry
    {
        $registry = new InMemoryRuleRegistry();
        $this->registerBuiltinRules($registry);

        return $registry;
    }

    public function createEngine(?NormalizerConfiguration $configuration = null): NormalizerEngine
    {
        return new NormalizerEngine($this->createRegistry(), $configuration);
    }

    public function createAttributeNormalizer(?NormalizerConfiguration $configuration = null): AttributeNormalizer
    {
        return new AttributeNormalizer($this->createEngine($configuration));
    }

    private function registerBuiltinRules(InMemoryRuleRegistry $registry): void
    {
        // ── Object (4) ────────────────────────────────────────────
        $registry->register('datetime', new DateTimeRule());
        $registry->register('enum', new EnumRule());
        $registry->register('object_to_array', new ObjectToArrayRule());
        $registry->register('uuid', new UuidRule());

        // ── Type (4) ──────────────────────────────────────────────
        $registry->register('bool_to_string', new Type\BoolToStringRule());
        $registry->register('int_to_string', new Type\IntToStringRule());
        $registry->register('float_to_string', new Type\FloatToStringRule());
        $registry->register('null_to_default', new Type\NullToDefaultRule());

        // ── Collection (3) ────────────────────────────────────────
        $registry->register('sort_keys', new Collection\SortKeysRule());
        $registry->register('unique_values', new Collection\UniqueValuesRule());
        $registry->register('compact', new Collection\CompactRule());

        // ── Format (3) ────────────────────────────────────────────
        $registry->register('snake_case_keys', new Format\SnakeCaseKeysRule());
        $registry->register('camel_case_keys', new Format\CamelCaseKeysRule());
        $registry->register('prefix_keys', new Format\PrefixKeysRule());

        // ── Filter (3) ────────────────────────────────────────────
        $registry->register('whitelist_keys', new Filter\WhitelistKeysRule());
        $registry->register('blacklist_keys', new Filter\BlacklistKeysRule());
        $registry->register('default_values', new Filter\DefaultValuesRule());
    }
}
