<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core;

use KaririCode\Normalizer\Core\InMemoryRuleRegistry;
use KaririCode\Normalizer\Exception\InvalidRuleException;
use KaririCode\Normalizer\Exception\NormalizerCode;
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
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: InMemoryRuleRegistryTest ───────────────────────────────────
// The 17 aliases and the registry's refusals.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(InMemoryRuleRegistry::class)]
final class InMemoryRuleRegistryTest extends TestCase
{
    #[Test]
    public function theDefaultsAreTheSeventeenBuiltInRules(): void
    {
        $registry = InMemoryRuleRegistry::withDefaults();
        $expected = [
            'datetime' => DateTimeRule::class,
            'enum' => EnumRule::class,
            'object_to_array' => ObjectToArrayRule::class,
            'uuid' => UuidRule::class,
            'bool_to_string' => BoolToStringRule::class,
            'int_to_string' => IntToStringRule::class,
            'float_to_string' => FloatToStringRule::class,
            'null_to_default' => NullToDefaultRule::class,
            'sort_keys' => SortKeysRule::class,
            'unique_values' => UniqueValuesRule::class,
            'compact' => CompactRule::class,
            'snake_case_keys' => SnakeCaseKeysRule::class,
            'camel_case_keys' => CamelCaseKeysRule::class,
            'prefix_keys' => PrefixKeysRule::class,
            'whitelist_keys' => WhitelistKeysRule::class,
            'blacklist_keys' => BlacklistKeysRule::class,
            'default_values' => DefaultValuesRule::class,
        ];

        self::assertSame(array_keys($expected), $registry->aliases());

        foreach ($expected as $alias => $class) {
            self::assertTrue($registry->has($alias));
            self::assertInstanceOf($class, $registry->resolve($alias));
            self::assertSame($registry->resolve($alias), $registry->resolve($alias));
        }
    }

    #[Test]
    public function applicationsRegisterTheirOwnRules(): void
    {
        $registry = new InMemoryRuleRegistry();
        $rule = new IntToStringRule();

        self::assertSame([], $registry->aliases());
        self::assertFalse($registry->has('money'));
        $registry->register('money', $rule);
        self::assertTrue($registry->has('money'));
        self::assertSame($rule, $registry->resolve('money'));
        self::assertSame(['money'], $registry->aliases());
    }

    #[Test]
    public function anAliasIsTakenOnceAndNeverEmpty(): void
    {
        $registry = InMemoryRuleRegistry::withDefaults();

        foreach ([
            [static fn() => $registry->register('enum', new EnumRule()), NormalizerCode::DuplicateRuleAlias, '[NRM_3601] A rule is already registered under the alias "enum".'],
            [static fn() => $registry->register('', new EnumRule()), NormalizerCode::InvalidRuleDefinition, '[NRM_3603] A rule alias must not be empty.'],
            [static fn() => $registry->resolve('money'), NormalizerCode::UnknownRuleAlias, '[NRM_3602] No rule is registered under the alias "money".'],
        ] as [$call, $code, $message]) {
            try {
                $call();
                self::fail($message);
            } catch (InvalidRuleException $exception) {
                self::assertSame($code, $exception->errorCode);
                self::assertSame($message, $exception->getMessage());
            }
        }

        self::assertCount(17, $registry->aliases());
    }
}
