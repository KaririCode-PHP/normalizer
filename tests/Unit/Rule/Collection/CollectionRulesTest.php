<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Rule\Collection;

use KaririCode\Normalizer\Core\NormalizationContextImpl;
use KaririCode\Normalizer\Rule\Collection\{CompactRule, SortKeysRule, UniqueValuesRule};
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(SortKeysRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(UniqueValuesRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(CompactRule::class)]
final class CollectionRulesTest extends TestCase
{
    private function ctx(): \KaririCode\Normalizer\Contract\NormalizationContext
    {
        return NormalizationContextImpl::create()->withField('test');
    }

    public function testSortKeys(): void
    {
        $result = new SortKeysRule()->normalize(['c' => 3, 'a' => 1, 'b' => 2], $this->ctx());
        $this->assertSame(['a' => 1, 'b' => 2, 'c' => 3], $result);
    }

    public function testUniqueValues(): void
    {
        $result = new UniqueValuesRule()->normalize([1, 2, 2, 3, 1], $this->ctx());
        $this->assertSame([1, 2, 3], $result);
    }

    public function testCompact(): void
    {
        $result = new CompactRule()->normalize(['a' => 1, 'b' => null, 'c' => '', 'd' => 0], $this->ctx());
        $this->assertSame(['a' => 1, 'd' => 0], $result);
    }

    // ── Denormalize / supportsXxx coverage ──

    public function testSortKeysDenormalizePassthrough(): void
    {
        $rule = new SortKeysRule();
        $this->assertSame('x', $rule->denormalize('x', $this->ctx()));
    }

    public function testSortKeysNonArrayPassthrough(): void
    {
        $rule = new SortKeysRule();
        $this->assertSame('string', $rule->normalize('string', $this->ctx()));
    }

    public function testSortKeysSupports(): void
    {
        $rule = new SortKeysRule();
        $this->assertTrue($rule->supportsNormalization(['a' => 1], $this->ctx()));
        $this->assertFalse($rule->supportsNormalization('str', $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization('x', 'string', $this->ctx()));
    }

    public function testUniqueValuesDenormalizePassthrough(): void
    {
        $rule = new UniqueValuesRule();
        $this->assertSame('x', $rule->denormalize('x', $this->ctx()));
    }

    public function testUniqueValuesNonArrayPassthrough(): void
    {
        $rule = new UniqueValuesRule();
        $this->assertSame('string', $rule->normalize('string', $this->ctx()));
    }

    public function testUniqueValuesSupports(): void
    {
        $rule = new UniqueValuesRule();
        $this->assertTrue($rule->supportsNormalization([1, 2], $this->ctx()));
        $this->assertFalse($rule->supportsNormalization(42, $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization('x', 'string', $this->ctx()));
    }

    public function testCompactDenormalizePassthrough(): void
    {
        $rule = new CompactRule();
        $this->assertSame('x', $rule->denormalize('x', $this->ctx()));
    }

    public function testCompactNonArrayPassthrough(): void
    {
        $rule = new CompactRule();
        $this->assertSame('string', $rule->normalize('string', $this->ctx()));
    }

    public function testCompactSupports(): void
    {
        $rule = new CompactRule();
        $this->assertTrue($rule->supportsNormalization(['a' => 1], $this->ctx()));
        $this->assertFalse($rule->supportsNormalization(null, $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization('x', 'string', $this->ctx()));
    }

    public function testGetName(): void
    {
        $this->assertSame('collection.sort_keys', new SortKeysRule()->getName());
        $this->assertSame('collection.unique_values', new UniqueValuesRule()->getName());
        $this->assertSame('collection.compact', new CompactRule()->getName());
    }
}
