<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Rule\Object;

use KaririCode\Normalizer\Core\NormalizationContextImpl;
use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Rule\Object\{DateTimeRule, EnumRule, ObjectToArrayRule, UuidRule};
use PHPUnit\Framework\TestCase;

enum Status: string { case Active = 'active'; case Inactive = 'inactive'; }

final class ObjectRulesTest extends TestCase
{
    private function ctx(array $params = []): NormalizationContext
    {
        return NormalizationContextImpl::create()->withField('test')->withParameters($params);
    }

    public function testDateTimeNormalize(): void
    {
        $dt = new \DateTimeImmutable('2025-02-28T12:00:00+00:00');
        $result = (new DateTimeRule())->normalize($dt, $this->ctx());
        $this->assertStringContainsString('2025-02-28', $result);
    }

    public function testDateTimeDenormalize(): void
    {
        $result = (new DateTimeRule())->denormalize('2025-02-28T12:00:00+00:00', $this->ctx());
        $this->assertInstanceOf(\DateTimeImmutable::class, $result);
    }

    public function testDateTimeCustomFormat(): void
    {
        $dt = new \DateTimeImmutable('2025-02-28');
        $result = (new DateTimeRule())->normalize($dt, $this->ctx(['format' => 'd/m/Y']));
        $this->assertSame('28/02/2025', $result);
    }

    public function testEnumNormalize(): void
    {
        $this->assertSame('active', (new EnumRule())->normalize(Status::Active, $this->ctx()));
    }

    public function testEnumDenormalize(): void
    {
        $ctx = $this->ctx(['enum_class' => Status::class]);
        $result = (new EnumRule())->denormalize('inactive', $ctx);
        $this->assertSame(Status::Inactive, $result);
    }

    public function testEnumDenormalizeInvalid(): void
    {
        $ctx = $this->ctx(['enum_class' => Status::class]);
        $this->assertSame('unknown', (new EnumRule())->denormalize('unknown', $ctx));
    }

    public function testObjectToArray(): void
    {
        $obj = new \stdClass();
        $obj->name = 'Walmir';
        $obj->age = 30;
        $result = (new ObjectToArrayRule())->normalize($obj, $this->ctx());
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
        $this->assertSame(42, (new DateTimeRule())->normalize(42, $this->ctx()));
        $this->assertSame('hello', (new EnumRule())->normalize('hello', $this->ctx()));
    }
}
