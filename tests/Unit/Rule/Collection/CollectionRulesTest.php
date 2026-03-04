<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Rule\Collection;

use KaririCode\Normalizer\Core\NormalizationContextImpl;
use KaririCode\Normalizer\Rule\Collection\{SortKeysRule, UniqueValuesRule, CompactRule};
use PHPUnit\Framework\TestCase;

final class CollectionRulesTest extends TestCase
{
    private function ctx(): \KaririCode\Normalizer\Contract\NormalizationContext
    {
        return NormalizationContextImpl::create()->withField('test');
    }

    public function testSortKeys(): void
    {
        $result = (new SortKeysRule())->normalize(['c' => 3, 'a' => 1, 'b' => 2], $this->ctx());
        $this->assertSame(['a' => 1, 'b' => 2, 'c' => 3], $result);
    }

    public function testUniqueValues(): void
    {
        $result = (new UniqueValuesRule())->normalize([1, 2, 2, 3, 1], $this->ctx());
        $this->assertSame([1, 2, 3], $result);
    }

    public function testCompact(): void
    {
        $result = (new CompactRule())->normalize(['a' => 1, 'b' => null, 'c' => '', 'd' => 0], $this->ctx());
        $this->assertSame(['a' => 1, 'd' => 0], $result);
    }
}
