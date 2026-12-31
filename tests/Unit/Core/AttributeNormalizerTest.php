<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core;

use DateTimeImmutable;
use KaririCode\Normalizer\Attribute\Normalize;
use KaririCode\Normalizer\Core\AttributeNormalizer;
use KaririCode\Normalizer\Core\AttributeRules;
use KaririCode\Normalizer\Core\NormalizerEngine;
use KaririCode\Normalizer\Core\PropertyType;
use KaririCode\Normalizer\Exception\InvalidAttributeException;
use KaririCode\Normalizer\Exception\InvalidRuleException;
use KaririCode\Normalizer\Exception\NormalizerCode;
use KaririCode\Normalizer\Exception\PropertyMismatchException;
use KaririCode\Normalizer\Core\Result\DenormalizedObject;
use KaririCode\Normalizer\Core\Rule\Type\IntToStringRule;
use KaririCode\Normalizer\Tests\Support\Customer;
use KaririCode\Normalizer\Tests\Support\Draft;
use KaririCode\Normalizer\Tests\Support\FailedInspection;
use KaririCode\Normalizer\Tests\Support\Guarded;
use KaririCode\Normalizer\Tests\Support\Plan;
use KaririCode\Normalizer\Tests\Support\ReflectionApplier;
use KaririCode\Normalizer\Tests\Support\ReflectionInspector;
use KaririCode\Normalizer\Tests\Support\RejectedChange;
use KaririCode\Normalizer\Tests\Support\Undeclared;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use stdClass;

// ── Unit: AttributeNormalizerTest ────────────────────────────────────
// #[Normalize] properties out, and copies of DTOs back in.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(AttributeNormalizer::class)]
#[CoversClass(AttributeRules::class)]
#[CoversClass(Normalize::class)]
#[CoversClass(DenormalizedObject::class)]
#[CoversClass(PropertyType::class)]
final class AttributeNormalizerTest extends TestCase
{
    private const string UUID = '550e8400-e29b-41d4-a716-446655440000';

    private ReflectionInspector $inspector;

    private ReflectionApplier $applier;

    private AttributeNormalizer $normalizer;

    #[\Override]
    protected function setUp(): void
    {
        $this->inspector = new ReflectionInspector();
        $this->applier = new ReflectionApplier();
        $this->normalizer = new AttributeNormalizer(new NormalizerEngine(), $this->inspector, $this->applier);
    }

    private static function customer(): Customer
    {
        return new Customer(
            id: '{550E8400-E29B-41D4-A716-446655440000}',
            name: 'Ana',
            since: new DateTimeImmutable('2026-11-28T10:30:00-03:00'),
            plan: Plan::Pro,
            tags: ['vip', '', 'vip', 'beta'],
            nickname: null,
            age: 41,
            passwordHash: 'secret-hash',
        );
    }

    #[Test]
    public function declaredPropertiesAreNormalizedByTheirRules(): void
    {
        $result = $this->normalizer->normalize(self::customer());

        self::assertSame([
            'id' => self::UUID,
            'name' => 'Ana',
            'since' => '2026-11-28T13:30:00.000000+00:00',
            'plan' => 'pro',
            'tags' => ['vip', 'beta'],
            'nickname' => '',
            'age' => '41',
        ], $result->converted);
        self::assertSame([Normalize::class], $this->inspector->inspected);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aCopyOfTheTargetTakesTheDeclaredValues(): void
    {
        $target = new Customer();
        $read = $this->normalizer->denormalize(
            data: ['id' => '550E8400E29B41D4A716446655440000', 'name' => 'Bia', 'since' => '2026-11-28T10:30:00.000000-03:00', 'plan' => 'pro', 'nickname' => '', 'age' => '41', 'passwordHash' => 'injected', 'unknown' => 1],
            target: $target,
        );
        $customer = $read->object;

        self::assertInstanceOf(Customer::class, $customer);
        self::assertNotSame($target, $customer);
        self::assertSame([self::UUID, 'Bia', Plan::Pro, null, 41, [], ''], [$customer->id, $customer->name, $customer->plan, $customer->nickname, $customer->age, $customer->tags, $customer->passwordHash]);
        self::assertSame('2026-11-28T13:30:00+00:00', $customer->since->format(DATE_ATOM));
        self::assertSame(['', 'Free', 0], [$target->name, $target->plan->name, $target->age]);
        self::assertSame(['id', 'name', 'since', 'plan', 'nickname', 'age'], array_keys($read->result->converted));
        self::assertCount(6, $this->applier->applied);
    }

    #[Test]
    public function aTargetWithUninitializedPropertiesIsFilledWhereTheDataHasValues(): void
    {
        $read = $this->normalizer->denormalize(data: ['count' => '3', 'title' => 'Draft 1', 'views' => 9], target: new Draft());
        $draft = $read->object;

        self::assertInstanceOf(Draft::class, $draft);
        self::assertSame([3, 'Draft 1'], [$draft->count, $draft->title]);
        self::assertFalse((new ReflectionProperty(Draft::class, 'views'))->isInitialized($draft), 'an undeclared property is never written');
        self::assertSame([], $this->inspector->inspected, 'the target is read from its class, not inspected');
    }

    #[Test]
    public function anObjectToNormalizeHasItsDeclaredPropertiesInitialized(): void
    {
        $this->expectException(FailedInspection::class);

        $this->normalizer->normalize(new Draft());
    }

    #[Test]
    public function theDeclarationsOfAClassAreReadWithoutValues(): void
    {
        $rules = AttributeRules::of(new Draft());

        self::assertTrue($rules->declared());
        self::assertSame(['count' => ['int_to_string'], 'title' => []], $rules->fieldRules());
        self::assertSame(['count' => null, 'title' => null], $rules->values());
        self::assertFalse(AttributeRules::of(new Undeclared())->declared());
    }

    #[Test]
    #[Group('fail-closed')]
    public function nothingToWriteGivesTheTargetItself(): void
    {
        $target = new Customer(name: 'Ana');
        $read = $this->normalizer->denormalize(data: ['passwordHash' => 'x'], target: $target);

        self::assertSame($target, $read->object);
        self::assertSame([], $read->result->converted);
        self::assertSame([], $this->applier->applied);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aValueThatDoesNotFitItsPropertyIsRefused(): void
    {
        try {
            $this->normalizer->denormalize(data: ['age' => '4.5'], target: new Customer());
            self::fail('The value was written.');
        } catch (PropertyMismatchException $exception) {
            self::assertSame(NormalizerCode::PropertyMismatch, $exception->errorCode);
            self::assertSame('[NRM_3630] The denormalized value of "' . str_replace('\\', '\\\\', Customer::class) . '::$age" does not fit it (string given).', $exception->getMessage());
            self::assertNull($exception->getPrevious());
        }

        self::assertSame([], $this->applier->applied);
    }

    #[Test]
    #[Group('fail-closed')]
    public function anEnumPropertyTakesOnlyACase(): void
    {
        $this->expectException(PropertyMismatchException::class);
        $this->expectExceptionMessage('does not fit it (string given).');

        $this->normalizer->denormalize(data: ['plan' => 'gold'], target: new Customer());
    }

    #[Test]
    #[Group('fail-closed')]
    public function aChangeTheApplierRejectsIsRefusedWithItsCause(): void
    {
        $normalizer = new AttributeNormalizer(new NormalizerEngine(), new ReflectionInspector(), new ReflectionApplier());

        self::assertSame(['quantity' => '1'], $normalizer->normalize(new Guarded())->converted);
        self::assertInstanceOf(Guarded::class, $normalizer->denormalize(data: ['quantity' => '3'], target: new Guarded())->object);

        try {
            $normalizer->denormalize(data: ['quantity' => '-1'], target: new Guarded());
            self::fail('The change was applied.');
        } catch (PropertyMismatchException $exception) {
            self::assertStringEndsWith('Guarded::$quantity" does not fit it (int given).', $exception->getMessage());
            self::assertInstanceOf(RejectedChange::class, $exception->getPrevious());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function aClassWithoutNormalizeIsRefusedBothWays(): void
    {
        foreach ([
            fn(): mixed => $this->normalizer->normalize(new Undeclared()),
            fn(): mixed => $this->normalizer->denormalize(data: ['name' => 'y'], target: new Undeclared()),
        ] as $call) {
            try {
                $call();
                self::fail('The class was accepted.');
            } catch (InvalidAttributeException $exception) {
                self::assertSame(NormalizerCode::InvalidAttribute, $exception->errorCode);
                self::assertStringEndsWith('Undeclared" declares no #[Normalize] property, so there is nothing to normalize or fill.', $exception->getMessage());
            }
        }
    }

    #[Test]
    public function theAttributeTakesRulesPositionallyOnly(): void
    {
        $rule = new IntToStringRule();

        self::assertSame([], (new Normalize())->rules);
        self::assertSame(['compact', $rule, ['enum', ['enum_class' => Plan::class]]], (new Normalize('compact', $rule, ['enum', ['enum_class' => Plan::class]]))->rules);

        try {
            new Normalize('compact', format: 'Y-m-d', zone: 'UTC');
            self::fail('Named arguments were accepted.');
        } catch (InvalidRuleException $exception) {
            self::assertSame(NormalizerCode::NamedAttributeArguments, $exception->errorCode);
            self::assertSame("[NRM_3606] #[Normalize] takes no named arguments (format, zone); pass parameters as ['alias', ['parameter' => value]].", $exception->getMessage());
        }
    }

    #[Test]
    public function repeatedAttributesAddTheirRulesInOrder(): void
    {
        $rules = new AttributeRules();
        $rules->handleAttribute('a', new Normalize('compact'), [1]);
        $rules->handleAttribute('a', new Normalize('sort_keys'), [2]);
        $rules->handleAttribute('b', new stdClass(), 'ignored');
        $rules->handleAttribute('c', new Normalize(), 'carried');

        self::assertTrue($rules->declared());
        self::assertSame(['a' => [1], 'c' => 'carried'], $rules->values());
        self::assertSame(['a' => ['compact', 'sort_keys'], 'c' => []], $rules->fieldRules());
        self::assertFalse((new AttributeRules())->declared());
    }
}
