<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Rule\Filter;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Core\NormalizationContextImpl;
use KaririCode\Normalizer\Rule\Filter\{BlacklistKeysRule, DefaultValuesRule, WhitelistKeysRule};
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(WhitelistKeysRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(BlacklistKeysRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(DefaultValuesRule::class)]
final class FilterRulesTest extends TestCase
{
    private function ctx(array $params = []): NormalizationContext
    {
        return NormalizationContextImpl::create()->withField('test')->withParameters($params);
    }

    public function testWhitelistKeys(): void
    {
        $result = new WhitelistKeysRule()->normalize(
            ['id' => 1, 'name' => 'A', 'secret' => 'x', 'email' => 'a@b.c'],
            $this->ctx(['keys' => ['id', 'name', 'email']]),
        );
        $this->assertSame(['id' => 1, 'name' => 'A', 'email' => 'a@b.c'], $result);
    }

    public function testBlacklistKeys(): void
    {
        $result = new BlacklistKeysRule()->normalize(
            ['id' => 1, 'password' => 'secret', 'name' => 'A'],
            $this->ctx(['keys' => ['password']]),
        );
        $this->assertSame(['id' => 1, 'name' => 'A'], $result);
    }

    public function testDefaultValues(): void
    {
        $result = new DefaultValuesRule()->denormalize(
            ['name' => 'Walmir'],
            $this->ctx(['defaults' => ['name' => '', 'role' => 'user', 'active' => true]]),
        );
        $this->assertSame('Walmir', $result['name']);
        $this->assertSame('user', $result['role']);
        $this->assertTrue($result['active']);
    }

    // ── Supports / passthrough coverage ──

    public function testWhitelistKeysNonArrayPassthrough(): void
    {
        $rule = new WhitelistKeysRule();
        $this->assertSame('str', $rule->normalize('str', $this->ctx(['keys' => ['a']])));
    }

    public function testWhitelistKeysDenormalizePassthrough(): void
    {
        $rule = new WhitelistKeysRule();
        $this->assertSame('x', $rule->denormalize('x', $this->ctx()));
    }

    public function testWhitelistKeysSupports(): void
    {
        $rule = new WhitelistKeysRule();
        $this->assertTrue($rule->supportsNormalization(['a' => 1], $this->ctx()));
        $this->assertFalse($rule->supportsNormalization('s', $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization('x', 'string', $this->ctx()));
    }

    public function testBlacklistKeysNonArrayPassthrough(): void
    {
        $rule = new BlacklistKeysRule();
        $this->assertSame('str', $rule->normalize('str', $this->ctx(['keys' => ['a']])));
    }

    public function testBlacklistKeysDenormalizePassthrough(): void
    {
        $rule = new BlacklistKeysRule();
        $this->assertSame('x', $rule->denormalize('x', $this->ctx()));
    }

    public function testBlacklistKeysSupports(): void
    {
        $rule = new BlacklistKeysRule();
        $this->assertTrue($rule->supportsNormalization(['a' => 1], $this->ctx()));
        $this->assertFalse($rule->supportsNormalization(42, $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization('x', 'string', $this->ctx()));
    }

    public function testDefaultValuesNormalizePassthrough(): void
    {
        $rule = new DefaultValuesRule();
        // normalize is a passthrough — the rule is only useful in denormalize direction
        $this->assertSame(['a' => 1], $rule->normalize(['a' => 1], $this->ctx()));
    }

    public function testDefaultValuesSupports(): void
    {
        $rule = new DefaultValuesRule();
        $this->assertFalse($rule->supportsNormalization(['a' => 1], $this->ctx()));
        $this->assertTrue($rule->supportsDenormalization(['a' => 1], 'array', $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization('str', 'string', $this->ctx()));
    }

    public function testDefaultValuesDenormalizeNonArrayPassthrough(): void
    {
        $rule = new DefaultValuesRule();
        // denormalize with non-array input must pass through unchanged
        $this->assertSame('hello', $rule->denormalize('hello', $this->ctx(['defaults' => ['x' => 1]])));
        $this->assertNull($rule->denormalize(null, $this->ctx()));
    }

    public function testGetName(): void
    {
        $this->assertSame('filter.whitelist_keys', new WhitelistKeysRule()->getName());
        $this->assertSame('filter.blacklist_keys', new BlacklistKeysRule()->getName());
        $this->assertSame('filter.default_values', new DefaultValuesRule()->getName());
    }
}
