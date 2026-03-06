<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core;

use KaririCode\Normalizer\Core\InMemoryRuleRegistry;
use KaririCode\Normalizer\Exception\InvalidRuleException;
use KaririCode\Normalizer\Rule\Object\DateTimeRule;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(InMemoryRuleRegistry::class)]
final class InMemoryRuleRegistryTest extends TestCase
{
    public function testRegisterAndResolve(): void
    {
        $registry = new InMemoryRuleRegistry();
        $rule = new DateTimeRule();
        $registry->register('dt', $rule);
        $this->assertTrue($registry->has('dt'));
        $this->assertSame($rule, $registry->resolve('dt'));
    }

    public function testDuplicateThrows(): void
    {
        $registry = new InMemoryRuleRegistry();
        $registry->register('dt', new DateTimeRule());
        $this->expectException(InvalidRuleException::class);
        $registry->register('dt', new DateTimeRule());
    }

    public function testUnknownThrows(): void
    {
        $this->expectException(InvalidRuleException::class);
        new InMemoryRuleRegistry()->resolve('nope');
    }

    public function testAliases(): void
    {
        $registry = new InMemoryRuleRegistry();
        $registry->register('dt', new DateTimeRule());
        $registry->register('dt2', new DateTimeRule());
        $this->assertSame(['dt', 'dt2'], $registry->aliases());
    }

    public function testHasReturnsFalseForMissingAlias(): void
    {
        $registry = new InMemoryRuleRegistry();
        $this->assertFalse($registry->has('nonexistent'));
    }
}
