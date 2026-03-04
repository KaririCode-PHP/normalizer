<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Rule\Type;

use KaririCode\Normalizer\Core\NormalizationContextImpl;
use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Rule\Type\{BoolToStringRule, IntToStringRule, FloatToStringRule, NullToDefaultRule};
use PHPUnit\Framework\TestCase;

final class TypeRulesTest extends TestCase
{
    private function ctx(array $params = []): NormalizationContext
    {
        return NormalizationContextImpl::create()->withField('test')->withParameters($params);
    }

    public function testBoolToStringRoundtrip(): void
    {
        $rule = new BoolToStringRule();
        $this->assertSame('true', $rule->normalize(true, $this->ctx()));
        $this->assertSame('false', $rule->normalize(false, $this->ctx()));
        $this->assertTrue($rule->denormalize('true', $this->ctx()));
        $this->assertFalse($rule->denormalize('false', $this->ctx()));
    }

    public function testBoolCustomValues(): void
    {
        $rule = new BoolToStringRule();
        $ctx = $this->ctx(['true_value' => 'yes', 'false_value' => 'no']);
        $this->assertSame('yes', $rule->normalize(true, $ctx));
        $this->assertTrue($rule->denormalize('yes', $ctx));
    }

    public function testIntToStringRoundtrip(): void
    {
        $rule = new IntToStringRule();
        $this->assertSame('42', $rule->normalize(42, $this->ctx()));
        $this->assertSame(42, $rule->denormalize('42', $this->ctx()));
        $this->assertSame(-7, $rule->denormalize('-7', $this->ctx()));
    }

    public function testFloatToStringRoundtrip(): void
    {
        $rule = new FloatToStringRule();
        $this->assertSame('3.14', $rule->normalize(3.14159, $this->ctx(['precision' => 2])));
        $this->assertSame(3.14, $rule->denormalize('3.14', $this->ctx()));
    }

    public function testNullToDefault(): void
    {
        $rule = new NullToDefaultRule();
        $this->assertSame('N/A', $rule->normalize(null, $this->ctx(['default' => 'N/A'])));
        $this->assertSame('hello', $rule->normalize('hello', $this->ctx(['default' => 'N/A'])));
        $this->assertNull($rule->denormalize('N/A', $this->ctx(['default' => 'N/A'])));
    }
}
