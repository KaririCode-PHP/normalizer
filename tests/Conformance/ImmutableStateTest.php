<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Conformance;

use KaririCode\Normalizer\Core\NormalizationContextImpl;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(NormalizationContextImpl::class)]
final class ImmutableStateTest extends TestCase
{
    public function testContextImmutability(): void
    {
        $ctx = NormalizationContextImpl::create();
        $ctx2 = $ctx->withField('email');
        $this->assertNotSame($ctx, $ctx2);
        $this->assertSame('', $ctx->getFieldName());
        $this->assertSame('email', $ctx2->getFieldName());
    }

    public function testContextWithParametersImmutability(): void
    {
        $ctx = NormalizationContextImpl::create();
        $ctx2 = $ctx->withParameters(['x' => 1]);
        $this->assertNotSame($ctx, $ctx2);
        $this->assertSame([], $ctx->getParameters());
    }
}
