<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Conformance;

use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Object\DateTimeRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Object\EnumRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Object\ObjectToArrayRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Object\UuidRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Type\BoolToStringRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Type\IntToStringRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Type\FloatToStringRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Type\NullToDefaultRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Collection\SortKeysRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Collection\UniqueValuesRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Collection\CompactRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Format\SnakeCaseKeysRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Format\CamelCaseKeysRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Format\PrefixKeysRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Filter\WhitelistKeysRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Filter\BlacklistKeysRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\KaririCode\Normalizer\Rule\Filter\DefaultValuesRule::class)]
final class ArchitecturalContractTest extends TestCase
{
    private const RULE_CLASSES = [
        \KaririCode\Normalizer\Rule\Object\DateTimeRule::class,
        \KaririCode\Normalizer\Rule\Object\EnumRule::class,
        \KaririCode\Normalizer\Rule\Object\ObjectToArrayRule::class,
        \KaririCode\Normalizer\Rule\Object\UuidRule::class,
        \KaririCode\Normalizer\Rule\Type\BoolToStringRule::class,
        \KaririCode\Normalizer\Rule\Type\IntToStringRule::class,
        \KaririCode\Normalizer\Rule\Type\FloatToStringRule::class,
        \KaririCode\Normalizer\Rule\Type\NullToDefaultRule::class,
        \KaririCode\Normalizer\Rule\Collection\SortKeysRule::class,
        \KaririCode\Normalizer\Rule\Collection\UniqueValuesRule::class,
        \KaririCode\Normalizer\Rule\Collection\CompactRule::class,
        \KaririCode\Normalizer\Rule\Format\SnakeCaseKeysRule::class,
        \KaririCode\Normalizer\Rule\Format\CamelCaseKeysRule::class,
        \KaririCode\Normalizer\Rule\Format\PrefixKeysRule::class,
        \KaririCode\Normalizer\Rule\Filter\WhitelistKeysRule::class,
        \KaririCode\Normalizer\Rule\Filter\BlacklistKeysRule::class,
        \KaririCode\Normalizer\Rule\Filter\DefaultValuesRule::class,
    ];

    public function testAllRulesAreFinalReadonly(): void
    {
        foreach (self::RULE_CLASSES as $class) {
            $ref = new \ReflectionClass($class);
            $this->assertTrue($ref->isFinal(), "{$class} must be final");
            $this->assertTrue($ref->isReadOnly(), "{$class} must be readonly");
        }
    }

    public function testAllRulesImplementContract(): void
    {
        foreach (self::RULE_CLASSES as $class) {
            $this->assertTrue(
                is_subclass_of($class, \KaririCode\Normalizer\Contract\NormalizationRule::class),
                "{$class} must implement NormalizationRule",
            );
        }
    }

    public function testRuleCount(): void
    {
        $this->assertCount(17, self::RULE_CLASSES);
    }
}
