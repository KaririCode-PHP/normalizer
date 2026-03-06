<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Rule\Object;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Core\NormalizationContextImpl;
use KaririCode\Normalizer\Rule\Object\{DateTimeRule, EnumRule, ObjectToArrayRule, UuidRule};
use PHPUnit\Framework\TestCase;

enum Status: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}

#[\PHPUnit\Framework\Attributes\CoversClass(DateTimeRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(EnumRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(ObjectToArrayRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(UuidRule::class)]
final class ObjectRulesTest extends TestCase
{
    private function ctx(array $params = []): NormalizationContext
    {
        return NormalizationContextImpl::create()->withField('test')->withParameters($params);
    }

    public function testDateTimeNormalize(): void
    {
        $dt = new \DateTimeImmutable('2025-02-28T12:00:00+00:00');
        $result = new DateTimeRule()->normalize($dt, $this->ctx());
        $this->assertStringContainsString('2025-02-28', $result);
    }

    public function testDateTimeDenormalize(): void
    {
        $result = new DateTimeRule()->denormalize('2025-02-28T12:00:00+00:00', $this->ctx());
        $this->assertInstanceOf(\DateTimeImmutable::class, $result);
    }

    public function testDateTimeCustomFormat(): void
    {
        $dt = new \DateTimeImmutable('2025-02-28');
        $result = new DateTimeRule()->normalize($dt, $this->ctx(['format' => 'd/m/Y']));
        $this->assertSame('28/02/2025', $result);
    }

    public function testEnumNormalize(): void
    {
        $this->assertSame('active', new EnumRule()->normalize(Status::Active, $this->ctx()));
    }

    public function testEnumDenormalize(): void
    {
        $ctx = $this->ctx(['enum_class' => Status::class]);
        $result = new EnumRule()->denormalize('inactive', $ctx);
        $this->assertSame(Status::Inactive, $result);
    }

    public function testEnumDenormalizeInvalid(): void
    {
        $ctx = $this->ctx(['enum_class' => Status::class]);
        $this->assertSame('unknown', new EnumRule()->denormalize('unknown', $ctx));
    }

    public function testEnumDenormalizeMixedTypePassthrough(): void
    {
        // non-int/non-string value is returned as-is before BackedEnum::from()
        $ctx = $this->ctx(['enum_class' => Status::class]);
        $this->assertSame(3.14, new EnumRule()->denormalize(3.14, $ctx));
        $this->assertNull(new EnumRule()->denormalize(null, $ctx));
    }

    public function testObjectToArray(): void
    {
        $obj = new \stdClass();
        $obj->name = 'Walmir';
        $obj->age = 30;
        $result = new ObjectToArrayRule()->normalize($obj, $this->ctx());
        $this->assertSame(['name' => 'Walmir', 'age' => 30], $result);
    }

    public function testUuid(): void
    {
        $rule = new UuidRule();
        $this->assertSame(
            '550e8400-e29b-41d4-a716-446655440000',
            $rule->normalize('  550E8400-E29B-41D4-A716-446655440000 ', $this->ctx()),
        );
    }

    public function testNonMatchingPassthrough(): void
    {
        $this->assertSame(42, new DateTimeRule()->normalize(42, $this->ctx()));
        $this->assertSame('hello', new EnumRule()->normalize('hello', $this->ctx()));
    }

    // ── Supports / denormalize coverage ──

    public function testDateTimeSupports(): void
    {
        $rule = new DateTimeRule();
        $dt = new \DateTimeImmutable();
        $this->assertTrue($rule->supportsNormalization($dt, $this->ctx()));
        $this->assertFalse($rule->supportsNormalization('str', $this->ctx()));
        $this->assertTrue($rule->supportsDenormalization('2025-01-01', \DateTimeImmutable::class, $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization('str', 'string', $this->ctx()));
    }

    public function testDateTimeDenormalizeEmptyStringPassthrough(): void
    {
        $rule = new DateTimeRule();
        $this->assertSame('', $rule->denormalize('', $this->ctx()));
        $this->assertSame(42, $rule->denormalize(42, $this->ctx()));
    }

    public function testDateTimeDenormalizeBadFormatPassthrough(): void
    {
        // The value is a non-matching format — fallback returns the raw string
        $rule = new DateTimeRule();
        $ctx = $this->ctx(['format' => 'd/m/Y']);
        // 'notadate' cannot be parsed, result is the raw string
        $result = $rule->denormalize('notadate', $ctx);
        $this->assertSame('notadate', $result);
    }

    public function testEnumSupports(): void
    {
        $rule = new EnumRule();
        $this->assertTrue($rule->supportsNormalization(Status::Active, $this->ctx()));
        $this->assertFalse($rule->supportsNormalization('str', $this->ctx()));
        $this->assertTrue($rule->supportsDenormalization('active', Status::class, $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization('active', 'string', $this->ctx()));
    }

    public function testEnumDenormalizeNoClass(): void
    {
        $result = new EnumRule()->denormalize('active', $this->ctx());
        $this->assertSame('active', $result);
    }

    public function testObjectToArrayNonObjectPassthrough(): void
    {
        $rule = new ObjectToArrayRule();
        $this->assertSame('str', $rule->normalize('str', $this->ctx()));
    }

    public function testObjectToArrayDeepConversion(): void
    {
        $inner = new \stdClass();
        $inner->city = 'Fortaleza';
        $outer = new \stdClass();
        $outer->address = $inner;
        $outer->name = 'Walmir';
        $result = new ObjectToArrayRule()->normalize($outer, $this->ctx(['deep' => true]));
        $this->assertSame(['address' => ['city' => 'Fortaleza'], 'name' => 'Walmir'], $result);
    }

    public function testObjectToArrayNonDeep(): void
    {
        $inner = new \stdClass();
        $inner->city = 'Fortaleza';
        $outer = new \stdClass();
        $outer->address = $inner;
        $result = new ObjectToArrayRule()->normalize($outer, $this->ctx(['deep' => false]));
        $this->assertInstanceOf(\stdClass::class, $result['address']);
    }

    public function testObjectToArrayDeepWithNestedArrays(): void
    {
        // deepConvert: nested array within a stdClass array — triggers the is_array branch
        $outer = new \stdClass();
        $outer->tags = ['php', 'arfa'];
        $outer->meta = ['key' => 'value'];
        $result = new ObjectToArrayRule()->normalize($outer, $this->ctx(['deep' => true]));
        $this->assertSame(['php', 'arfa'], $result['tags']);
        $this->assertSame(['key' => 'value'], $result['meta']);
    }

    public function testObjectToArrayWithPublicPropertiesClass(): void
    {
        $rule = new ObjectToArrayRule();
        $obj = new class () {
            public string $name = 'Walmir';
            public int $age = 30;
            private string $secret = 'hidden';
        };
        $result = $rule->normalize($obj, $this->ctx());
        $this->assertSame(['name' => 'Walmir', 'age' => 30], $result);
        $this->assertArrayNotHasKey('secret', $result);
    }

    public function testObjectToArrayDenormalizePassthrough(): void
    {
        $rule = new ObjectToArrayRule();
        $this->assertSame('x', $rule->denormalize('x', $this->ctx()));
    }

    public function testObjectToArraySupports(): void
    {
        $rule = new ObjectToArrayRule();
        $this->assertTrue($rule->supportsNormalization(new \stdClass(), $this->ctx()));
        $this->assertFalse($rule->supportsNormalization('str', $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization('x', 'string', $this->ctx()));
    }

    public function testUuidDenormalizePassthrough(): void
    {
        $rule = new UuidRule();
        $this->assertSame('x', $rule->denormalize('x', $this->ctx()));
    }

    public function testUuidSupports(): void
    {
        $rule = new UuidRule();
        // supportsNormalization returns true for any string
        $this->assertTrue($rule->supportsNormalization('550E8400-E29B-41D4-A716-446655440000', $this->ctx()));
        $this->assertTrue($rule->supportsNormalization('any-string', $this->ctx()));
        $this->assertFalse($rule->supportsNormalization(42, $this->ctx()));
        // supportsDenormalization also checks is_string($data)
        $this->assertTrue($rule->supportsDenormalization('x', 'string', $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization(42, 'int', $this->ctx()));
    }

    public function testUuidNonStringPassthrough(): void
    {
        $rule = new UuidRule();
        $this->assertSame(42, $rule->normalize(42, $this->ctx()));
    }

    public function testGetName(): void
    {
        $this->assertSame('object.datetime', new DateTimeRule()->getName());
        $this->assertSame('object.enum', new EnumRule()->getName());
        $this->assertSame('object.to_array', new ObjectToArrayRule()->getName());
        $this->assertSame('object.uuid', new UuidRule()->getName());
    }
}
