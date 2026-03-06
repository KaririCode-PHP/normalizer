<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core;

use KaririCode\Normalizer\Core\NormalizationContextImpl;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(NormalizationContextImpl::class)]
final class NormalizationContextImplTest extends TestCase
{
    public function testCreateDefaults(): void
    {
        $ctx = NormalizationContextImpl::create('json');
        $this->assertSame('', $ctx->getFieldName());
        $this->assertSame('json', $ctx->getFormat());
        $this->assertSame(0, $ctx->getDepth());
        $this->assertNull($ctx->getTargetType());
    }

    public function testWithFieldReturnsNewInstance(): void
    {
        $ctx = NormalizationContextImpl::create();
        $ctx2 = $ctx->withField('name');
        $this->assertNotSame($ctx, $ctx2);
        $this->assertSame('name', $ctx2->getFieldName());
    }

    public function testWithParametersMerges(): void
    {
        $ctx = NormalizationContextImpl::create()
            ->withParameters(['a' => 1])
            ->withParameters(['b' => 2]);
        $this->assertSame(1, $ctx->getParameter('a'));
        $this->assertSame(2, $ctx->getParameter('b'));
    }

    public function testWithTargetType(): void
    {
        $ctx = NormalizationContextImpl::create()->withTargetType('App\\User');
        $this->assertSame('App\\User', $ctx->getTargetType());
    }

    public function testWithDepth(): void
    {
        $ctx = NormalizationContextImpl::create()->withDepth(3);
        $this->assertSame(3, $ctx->getDepth());
    }

    public function testGetFormatNullDefault(): void
    {
        $ctx = NormalizationContextImpl::create();
        $this->assertNull($ctx->getFormat());
    }

    public function testGetParameterWithDefault(): void
    {
        $ctx = NormalizationContextImpl::create();
        $this->assertSame('default_val', $ctx->getParameter('missing', 'default_val'));
    }
}
