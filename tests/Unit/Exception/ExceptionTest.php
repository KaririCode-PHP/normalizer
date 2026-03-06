<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Exception;

use KaririCode\Normalizer\Exception\InvalidRuleException;
use KaririCode\Normalizer\Exception\NormalizationException;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(NormalizationException::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(InvalidRuleException::class)]
final class ExceptionTest extends TestCase
{
    public function testNormalizationExceptionMaxDepth(): void
    {
        $e = NormalizationException::maxDepthExceeded(5);
        $this->assertInstanceOf(NormalizationException::class, $e);
        $this->assertInstanceOf(\RuntimeException::class, $e);
        $this->assertStringContainsString('5', $e->getMessage());
    }

    public function testNormalizationExceptionUnsupportedType(): void
    {
        $e = NormalizationException::unsupportedType('SomeClass');
        $this->assertInstanceOf(NormalizationException::class, $e);
        $this->assertStringContainsString('SomeClass', $e->getMessage());
    }

    public function testInvalidRuleExceptionUnknownAlias(): void
    {
        $e = InvalidRuleException::unknownAlias('my_rule');
        $this->assertInstanceOf(InvalidRuleException::class, $e);
        $this->assertInstanceOf(\InvalidArgumentException::class, $e);
        $this->assertStringContainsString('my_rule', $e->getMessage());
    }

    public function testInvalidRuleExceptionDuplicateAlias(): void
    {
        $e = InvalidRuleException::duplicateAlias('datetime');
        $this->assertInstanceOf(InvalidRuleException::class, $e);
        $this->assertStringContainsString('datetime', $e->getMessage());
    }
}
