<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Rule\Filter;

use KaririCode\Normalizer\Core\NormalizationContextImpl;
use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Rule\Filter\{WhitelistKeysRule, BlacklistKeysRule, DefaultValuesRule};
use PHPUnit\Framework\TestCase;

final class FilterRulesTest extends TestCase
{
    private function ctx(array $params = []): NormalizationContext
    {
        return NormalizationContextImpl::create()->withField('test')->withParameters($params);
    }

    public function testWhitelistKeys(): void
    {
        $result = (new WhitelistKeysRule())->normalize(
            ['id' => 1, 'name' => 'A', 'secret' => 'x', 'email' => 'a@b.c'],
            $this->ctx(['keys' => ['id', 'name', 'email']]),
        );
        $this->assertSame(['id' => 1, 'name' => 'A', 'email' => 'a@b.c'], $result);
    }

    public function testBlacklistKeys(): void
    {
        $result = (new BlacklistKeysRule())->normalize(
            ['id' => 1, 'password' => 'secret', 'name' => 'A'],
            $this->ctx(['keys' => ['password']]),
        );
        $this->assertSame(['id' => 1, 'name' => 'A'], $result);
    }

    public function testDefaultValues(): void
    {
        $result = (new DefaultValuesRule())->denormalize(
            ['name' => 'Walmir'],
            $this->ctx(['defaults' => ['name' => '', 'role' => 'user', 'active' => true]]),
        );
        $this->assertSame('Walmir', $result['name']);
        $this->assertSame('user', $result['role']);
        $this->assertTrue($result['active']);
    }
}
