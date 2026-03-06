<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Rule\Type;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Core\NormalizationContextImpl;
use KaririCode\Normalizer\Rule\Type\{BoolToStringRule, FloatToStringRule, IntToStringRule, NullToDefaultRule};
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(BoolToStringRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(IntToStringRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(FloatToStringRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(NullToDefaultRule::class)]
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
        $this->assertSame(42, $rule->normalize(42, $this->ctx()));      // non-bool passthrough
        $this->assertTrue($rule->denormalize('true', $this->ctx()));
        $this->assertFalse($rule->denormalize('false', $this->ctx()));
        $this->assertSame(99, $rule->denormalize(99, $this->ctx()));    // non-string passthrough
    }

    public function testBoolCustomValues(): void
    {
        $rule = new BoolToStringRule();
        $ctx = $this->ctx(['true_value' => 'yes', 'false_value' => 'no']);
        $this->assertSame('yes', $rule->normalize(true, $ctx));
        $this->assertTrue($rule->denormalize('yes', $ctx));
        // Cover the false_value denormalize branch with default params
        $this->assertFalse($rule->denormalize('false', $this->ctx()));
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

    // ── Supports coverage ──

    public function testBoolToStringSupports(): void
    {
        $rule = new BoolToStringRule();
        $this->assertTrue($rule->supportsNormalization(true, $this->ctx()));
        $this->assertTrue($rule->supportsNormalization(false, $this->ctx()));
        $this->assertFalse($rule->supportsNormalization('str', $this->ctx()));
        $this->assertTrue($rule->supportsDenormalization('true', 'bool', $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization(42, 'int', $this->ctx()));
    }

    public function testIntToStringSupports(): void
    {
        $rule = new IntToStringRule();
        $this->assertTrue($rule->supportsNormalization(42, $this->ctx()));
        $this->assertFalse($rule->supportsNormalization('str', $this->ctx()));
        $this->assertTrue($rule->supportsDenormalization('42', 'int', $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization(42, 'string', $this->ctx()));
    }

    public function testIntToStringNonIntPassthrough(): void
    {
        $rule = new IntToStringRule();
        $this->assertSame('str', $rule->normalize('str', $this->ctx()));
        $this->assertSame(42, $rule->denormalize(42, $this->ctx()));
    }

    public function testFloatToStringSupports(): void
    {
        $rule = new FloatToStringRule();
        $this->assertTrue($rule->supportsNormalization(3.14, $this->ctx()));
        $this->assertFalse($rule->supportsNormalization(42, $this->ctx()));
        $this->assertTrue($rule->supportsDenormalization('3.14', 'float', $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization(3.14, 'int', $this->ctx()));
    }

    public function testFloatToStringNonFloatPassthrough(): void
    {
        $rule = new FloatToStringRule();
        $this->assertSame('str', $rule->normalize('str', $this->ctx()));
        $this->assertSame(3.14, $rule->denormalize(3.14, $this->ctx()));
    }

    public function testNullToDefaultSupports(): void
    {
        $rule = new NullToDefaultRule();
        $this->assertTrue($rule->supportsNormalization(null, $this->ctx()));
        $this->assertFalse($rule->supportsNormalization('str', $this->ctx()));
        // supportsDenormalization always returns true
        $this->assertTrue($rule->supportsDenormalization('x', 'string', $this->ctx()));
        $this->assertTrue($rule->supportsDenormalization(null, 'mixed', $this->ctx()));
    }

    public function testBoolCustomFalseValue(): void
    {
        $rule = new BoolToStringRule();
        $ctx = $this->ctx(['true_value' => 'yes', 'false_value' => 'no']);
        $this->assertSame('no', $rule->normalize(false, $ctx));
        $this->assertFalse($rule->denormalize('no', $ctx));
        // Unrecognised string: returned as-is (not bool)
        $this->assertSame('unknown', $rule->denormalize('unknown', $ctx));
    }

    public function testGetName(): void
    {
        $this->assertSame('type.bool_to_string', new BoolToStringRule()->getName());
        $this->assertSame('type.int_to_string', new IntToStringRule()->getName());
        $this->assertSame('type.float_to_string', new FloatToStringRule()->getName());
        $this->assertSame('type.null_to_default', new NullToDefaultRule()->getName());
    }
}
