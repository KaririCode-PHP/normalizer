<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core\Rule;

use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use KaririCode\Normalizer\Core\DateValue;
use KaririCode\Normalizer\Exception\NormalizerCode;
use KaririCode\Normalizer\Core\Rule\Object\DateTimeRule;
use KaririCode\Normalizer\Core\Rule\Object\EnumRule;
use KaririCode\Normalizer\Core\Rule\Object\ObjectToArrayRule;
use KaririCode\Normalizer\Core\Rule\Object\UuidRule;
use KaririCode\Normalizer\Tests\Support\Address;
use KaririCode\Normalizer\Tests\Support\Identifier;
use KaririCode\Normalizer\Tests\Support\Level;
use KaririCode\Normalizer\Tests\Support\Moment;
use KaririCode\Normalizer\Tests\Support\Node;
use KaririCode\Normalizer\Tests\Support\Plan;
use KaririCode\Normalizer\Tests\Support\RuleTestCase;
use KaririCode\Normalizer\Tests\Support\Suit;
use KaririCode\Normalizer\Tests\Support\TypedBase;
use KaririCode\Normalizer\Tests\Support\Undeclared;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use stdClass;

// ── Unit: ObjectRulesTest ────────────────────────────────────────────
// Dates, enum cases, objects and UUIDs, both ways.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(DateTimeRule::class)]
#[CoversClass(EnumRule::class)]
#[CoversClass(ObjectToArrayRule::class)]
#[CoversClass(UuidRule::class)]
#[CoversClass(DateValue::class)]
final class ObjectRulesTest extends RuleTestCase
{
    private const string UUID = '550e8400-e29b-41d4-a716-446655440000';

    #[Test]
    public function datesAreWrittenWithMicrosecondsAndTheirOffset(): void
    {
        $rule = new DateTimeRule();
        $date = new DateTimeImmutable('2026-11-28 10:30:00.123456', new DateTimeZone('America/Fortaleza'));

        self::assertNormalizes('2026-11-28T10:30:00.123456-03:00', $rule, $date);
        self::assertNormalizes('2026-11-28T13:30:00.123456+00:00', $rule, $date, ['timezone' => 'UTC']);
        self::assertNormalizes('28/11/2026', $rule, $date, ['format' => 'd/m/Y']);
        self::assertNormalizes('2026-11-28T10:30:00.000000+00:00', $rule, new DateTime('2026-11-28 10:30:00', new DateTimeZone('UTC')));
        self::assertNormalizes('2026-11-28', $rule, '2026-11-28');
        self::assertNormalizes(null, $rule, null);
        self::assertSame('object.datetime', $rule->name());
    }

    #[Test]
    public function aMutableDateIsNeverModified(): void
    {
        $date = new DateTime('2026-11-28 10:30:00', new DateTimeZone('America/Fortaleza'));

        self::assertNormalizes('2026-11-28T13:30:00.000000+00:00', new DateTimeRule(), $date, ['timezone' => 'UTC']);
        self::assertSame('America/Fortaleza', $date->getTimezone()->getName());
    }

    #[Test]
    public function stringsInTheFormatAreReadBackStrictly(): void
    {
        $rule = new DateTimeRule();
        $read = $rule->denormalize('2026-11-28T10:30:00.123456-03:00', self::context());

        self::assertInstanceOf(DateTimeImmutable::class, $read);
        self::assertSame(DateTimeImmutable::class, $read::class);
        self::assertSame('2026-11-28T10:30:00.123456-03:00', $read->format('Y-m-d\TH:i:s.uP'));
        self::assertDenormalizes('2026-02-30T10:30:00.000000+00:00', $rule, '2026-02-30T10:30:00.000000+00:00');
        self::assertDenormalizes('2026-11-28', $rule, '2026-11-28');
        self::assertDenormalizes('yesterday', $rule, 'yesterday');
        self::assertDenormalizes(20261128, $rule, 20261128);
        self::assertDenormalizes(null, $rule, null);
    }

    #[Test]
    public function theTimeZoneConvertsReadDatesAndPlacesStringsWithoutAnOffset(): void
    {
        $rule = new DateTimeRule();
        $converted = $rule->denormalize('2026-11-28T10:30:00.000000-03:00', self::context(['timezone' => 'UTC']));
        $kept = $rule->denormalize('2026-11-28T10:30:00.000000-03:00', self::context());
        $utc = $rule->denormalize('28/11/2026', self::context(['format' => 'd/m/Y']));
        $local = $rule->denormalize('28/11/2026', self::context(['format' => 'd/m/Y', 'timezone' => 'America/Fortaleza']));

        self::assertInstanceOf(DateTimeImmutable::class, $converted);
        self::assertInstanceOf(DateTimeImmutable::class, $kept);
        self::assertInstanceOf(DateTimeImmutable::class, $utc);
        self::assertInstanceOf(DateTimeImmutable::class, $local);
        self::assertSame(['2026-11-28 13:30', 'UTC'], [$converted->format('Y-m-d H:i'), $converted->getTimezone()->getName()]);
        self::assertSame(['2026-11-28 10:30', '-03:00'], [$kept->format('Y-m-d H:i'), $kept->getTimezone()->getName()]);
        self::assertSame('2026-11-28 00:00:00 +00:00', $utc->format('Y-m-d H:i:s P'));
        self::assertSame(['2026-11-28 00:00:00 -03:00', 'America/Fortaleza'], [$local->format('Y-m-d H:i:s P'), $local->getTimezone()->getName()]);
    }

    #[Test]
    public function readDatesTakeTheClassAsked(): void
    {
        $rule = new DateTimeRule();
        $mutable = $rule->denormalize('2026-11-28T10:30:00.000000+00:00', self::context(['class' => DateTime::class]));
        $own = $rule->denormalize('2026-11-28T10:30:00.000000+00:00', self::context(['class' => Moment::class]));

        self::assertInstanceOf(DateTime::class, $mutable);
        self::assertSame(DateTime::class, $mutable::class);
        self::assertInstanceOf(Moment::class, $own);
        self::assertSame('2026-11-28 10:30', $own->format('Y-m-d H:i'));
    }

    #[Test]
    public function datesRoundTripToTheMicrosecond(): void
    {
        $rule = new DateTimeRule();
        $date = new DateTimeImmutable('2026-11-28 23:59:59.999999', new DateTimeZone('Asia/Kolkata'));
        $plain = $rule->normalize($date, self::context());
        $read = $rule->denormalize($plain, self::context());

        self::assertSame('2026-11-28T23:59:59.999999+05:30', $plain);
        self::assertInstanceOf(DateTimeImmutable::class, $read);
        self::assertEquals($date, $read->setTimezone(new DateTimeZone('Asia/Kolkata')));
        self::assertSame($date->format('U.u'), $read->format('U.u'));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aMisconfiguredDateRuleIsRefusedWhateverTheValue(): void
    {
        $rule = new DateTimeRule();

        self::assertRefused($rule, ['format' => ''], NormalizerCode::InvalidRuleParameter, 'must be a non-empty date format.');
        self::assertRefused($rule, ['format' => ''], NormalizerCode::InvalidRuleParameter, 'must be a non-empty date format.', denormalize: true);
        // The rejected value stays out of the message (E-047; ADR-009).
        self::assertRefused($rule, ['timezone' => 'Mars/Olympus'], NormalizerCode::InvalidRuleParameter, 'must be a time zone identifier.');
        self::assertRefused($rule, ['timezone' => 'Mars/Olympus'], NormalizerCode::InvalidRuleParameter, 'must be a time zone identifier.', denormalize: true);
        self::assertRefused($rule, ['class' => stdClass::class], NormalizerCode::InvalidRuleParameter, 'must be DateTimeImmutable, DateTime or a subclass of either.', denormalize: true);
        self::assertRefused($rule, ['class' => 'Missing\\Clock'], NormalizerCode::InvalidRuleParameter, 'must be DateTimeImmutable, DateTime or a subclass of either.', denormalize: true, value: 'x');
        self::assertNormalizes('x', $rule, 'x', ['class' => stdClass::class]);
    }

    #[Test]
    public function enumCasesAreWrittenAsValuesOrNames(): void
    {
        $rule = new EnumRule();

        self::assertNormalizes('pro', $rule, Plan::Pro);
        self::assertNormalizes(2, $rule, Level::High);
        self::assertNormalizes('Hearts', $rule, Suit::Hearts);
        self::assertNormalizes('pro', $rule, 'pro');
        self::assertNormalizes(null, $rule, null);
        self::assertSame('object.enum', $rule->name());
    }

    #[Test]
    public function enumCasesAreReadBackOnlyFromTheirExactValueOrName(): void
    {
        $rule = new EnumRule();

        self::assertDenormalizes(Plan::Pro, $rule, 'pro', ['enum_class' => Plan::class]);
        self::assertDenormalizes('Pro', $rule, 'Pro', ['enum_class' => Plan::class]);
        self::assertDenormalizes('gold', $rule, 'gold', ['enum_class' => Plan::class]);
        self::assertDenormalizes(Level::High, $rule, 2, ['enum_class' => Level::class]);
        self::assertDenormalizes('2', $rule, '2', ['enum_class' => Level::class]);
        self::assertDenormalizes(9, $rule, 9, ['enum_class' => Level::class]);
        self::assertDenormalizes(Suit::Spades, $rule, 'Spades', ['enum_class' => Suit::class]);
        self::assertDenormalizes('spades', $rule, 'spades', ['enum_class' => Suit::class]);
        self::assertDenormalizes(Plan::Free, $rule, Plan::Free, ['enum_class' => Plan::class]);
        self::assertDenormalizes(null, $rule, null, ['enum_class' => Plan::class]);
        self::assertRoundTrip(Level::Low, 1, $rule, ['enum_class' => Level::class]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function readingCasesNeedsAnEnum(): void
    {
        $rule = new EnumRule();

        self::assertRefused($rule, [], NormalizerCode::MissingRuleParameter, 'needs the parameter "enum_class".', denormalize: true);
        self::assertRefused($rule, ['enum_class' => stdClass::class], NormalizerCode::InvalidRuleParameter, 'must be the name of an enum.', denormalize: true);
        self::assertRefused($rule, ['enum_class' => 'Missing\\Plan'], NormalizerCode::InvalidRuleParameter, 'must be the name of an enum.', denormalize: true);
    }

    #[Test]
    public function objectsBecomeTheirPublicInitializedProperties(): void
    {
        $rule = new ObjectToArrayRule();
        $address = new Address('Rua A', 'Juazeiro', 'x', 'y');
        $partial = new class {
            public int $set = 1;

            public int $unset;
        };
        $hooked = new class {
            public int $x = 2;

            public int $double {
                get => $this->x * 2;
            }
        };

        self::assertNormalizes(['tags' => ['x', 'y'], 'street' => 'Rua A', 'city' => 'Juazeiro'], $rule, $address);
        self::assertNormalizes(['set' => 1], $rule, $partial);
        self::assertNormalizes(['x' => 2, 'double' => 4], $rule, $hooked);
        self::assertSame('internal1', $address->note());
        self::assertSame('object.to_array', $rule->name());
    }

    #[Test]
    public function datesEnumsAndPlainValuesAreLeftForTheirOwnRules(): void
    {
        $rule = new ObjectToArrayRule();
        $date = new DateTimeImmutable('2026-11-28');
        $holder = new stdClass();
        $holder->when = $date;
        $holder->plan = Plan::Pro;
        $holder->inner = new stdClass();

        self::assertNormalizes(['when' => $date, 'plan' => Plan::Pro, 'inner' => []], $rule, $holder);
        self::assertNormalizes($date, $rule, $date);
        self::assertNormalizes(Plan::Pro, $rule, Plan::Pro);
        self::assertNormalizes(['a' => 1], $rule, ['a' => 1]);
        self::assertNormalizes('text', $rule, 'text');
    }

    #[Test]
    public function nestedObjectsBecomeArraysUnlessDeepIsOff(): void
    {
        $rule = new ObjectToArrayRule();
        $leaf = new Node('b');
        $root = new Node('a');
        $root->next = $leaf;
        $root->children = [$leaf, 'leaf', [$leaf]];
        $plainLeaf = ['next' => null, 'children' => [], 'name' => 'b'];

        self::assertNormalizes(['next' => $plainLeaf, 'children' => [$plainLeaf, 'leaf', [$plainLeaf]], 'name' => 'a'], $rule, $root);
        self::assertNormalizes(['next' => $leaf, 'children' => [$leaf, 'leaf', [$leaf]], 'name' => 'a'], $rule, $root, ['deep' => false]);
        self::assertRefused($rule, ['deep' => 'yes'], NormalizerCode::InvalidRuleParameter, 'must be a boolean, string given.');
    }

    #[Test]
    #[Group('fail-closed')]
    public function theObjectKeepsItsOwnObjectsBehindAReference(): void
    {
        $line = (object) ['sku' => 'a'];
        $order = (object) ['lines' => [$line]];
        $lines = &$order->lines;

        self::assertNormalizes(['lines' => [['sku' => 'a']]], new ObjectToArrayRule(), $order);

        self::assertContains($line, $lines);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aGraphWithACycleIsLeftAsItIs(): void
    {
        $rule = new ObjectToArrayRule();
        $self = new Node('self');
        $self->next = $self;
        $listed = new Node('listed');
        $listed->children = [new Node('child'), [$listed]];
        $loop = new Node('a');
        $loop->next = new Node('b');
        $loop->next->next = $loop;

        self::assertNormalizes($self, $rule, $self);
        self::assertNormalizes($listed, $rule, $listed);
        self::assertNormalizes($loop, $rule, $loop);
        self::assertNormalizes(['next' => $self, 'children' => [], 'name' => 'self'], $rule, $self, ['deep' => false]);
    }

    #[Test]
    public function mapsBuildTheClassThroughItsConstructor(): void
    {
        $rule = new ObjectToArrayRule();
        $built = $rule->denormalize(['street' => 'Rua B', 'tags' => ['x'], 'note' => 'leak', 'extra' => 1], self::context(['class' => Address::class]));
        $named = $rule->denormalize(['city' => 'Barbalha', 'street' => 'Rua C'], self::context(['class' => Address::class]));
        $empty = $rule->denormalize(['name' => 'ignored'], self::context(['class' => Undeclared::class]));

        self::assertInstanceOf(Address::class, $built);
        self::assertSame(['Rua B', 'Crato', [], 'internal1'], [$built->street, $built->city, $built->tags, $built->note()]);
        self::assertInstanceOf(Address::class, $named);
        self::assertSame(['Rua C', 'Barbalha'], [$named->street, $named->city]);
        self::assertInstanceOf(Undeclared::class, $empty);
        self::assertSame('x', $empty->name);
    }

    #[Test]
    #[Group('fail-closed')]
    public function mapsThatDoNotFitTheConstructorAreLeftAsTheyAre(): void
    {
        $rule = new ObjectToArrayRule();
        $address = new Address('Rua A');

        self::assertDenormalizes(['city' => 'Crato'], $rule, ['city' => 'Crato'], ['class' => Address::class]);
        self::assertDenormalizes(['street' => 12], $rule, ['street' => 12], ['class' => Address::class]);
        self::assertDenormalizes(['street' => '12'], $rule, ['street' => '12']);
        self::assertDenormalizes($address, $rule, $address, ['class' => Address::class]);
        self::assertDenormalizes('Rua A', $rule, 'Rua A', ['class' => Address::class]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aConstructorThatRefusesAValueIsHeard(): void
    {
        $strict = new class (1) {
            public function __construct(public int $quantity)
            {
                if ($quantity < 0) {
                    throw new DomainException('A quantity cannot be negative.');
                }
            }
        };

        $this->expectException(DomainException::class);
        (new ObjectToArrayRule())->denormalize(['quantity' => -1], self::context(['class' => $strict::class]));
    }

    #[Test]
    #[Group('fail-closed')]
    public function onlyInstantiableClassesAreBuilt(): void
    {
        $rule = new ObjectToArrayRule();

        foreach (['Missing\\Address', Plan::class, TypedBase::class, Identifier::class] as $class) {
            self::assertRefused($rule, ['class' => $class], NormalizerCode::InvalidRuleParameter, 'must be the name of an instantiable class.', denormalize: true, value: []);
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function uuidForms(): iterable
    {
        yield 'canonical' => [self::UUID];
        yield 'uppercase' => ['550E8400-E29B-41D4-A716-446655440000'];
        yield 'braces' => ['{550e8400-e29b-41d4-a716-446655440000}'];
        yield 'urn' => ['urn:uuid:550e8400-e29b-41d4-a716-446655440000'];
        yield 'urn in capitals' => ['URN:UUID:550E8400-E29B-41D4-A716-446655440000'];
        yield 'no hyphens' => ['550e8400e29b41d4a716446655440000'];
        yield 'braces without hyphens' => ['{550E8400E29B41D4A716446655440000}'];
    }

    #[Test]
    #[DataProvider('uuidForms')]
    public function uuidsAreWrittenInTheirCanonicalForm(string $uuid): void
    {
        self::assertNormalizes(self::UUID, new UuidRule(), $uuid);
        self::assertDenormalizes(self::UUID, new UuidRule(), $uuid);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function notUuids(): iterable
    {
        yield 'mixed hyphens' => ['550e8400-e29b41d4-a716-446655440000'];
        yield 'a line break after' => [self::UUID . "\n"];
        yield 'a letter past f' => ['550e8400-e29b-41d4-a716-44665544000g'];
        yield 'one digit short' => ['550e8400-e29b-41d4-a716-44665544000'];
        yield 'an open brace' => ['{' . self::UUID];
        yield 'a closing brace' => [self::UUID . '}'];
        yield 'an urn in braces' => ['{urn:uuid:' . self::UUID . '}'];
        yield 'a closing brace after another character' => ['x' . self::UUID . '}'];
        yield 'an opening brace before another character' => ['{' . self::UUID . 'x'];
        yield 'an array' => [[self::UUID]];
        yield 'a plain object' => [new stdClass()];
        yield 'spaces' => [' ' . self::UUID];
        yield 'empty' => [''];
        yield 'an int' => [550];
        yield 'null' => [null];
    }

    #[Test]
    #[DataProvider('notUuids')]
    #[Group('fail-closed')]
    public function otherValuesAreNotUuids(mixed $value): void
    {
        self::assertNormalizes($value, new UuidRule(), $value);
        self::assertDenormalizes($value, new UuidRule(), $value);
    }

    #[Test]
    public function uuidObjectsAreWrittenAndBuiltBack(): void
    {
        $rule = new UuidRule();
        $identifier = Identifier::fromString('550E8400-E29B-41D4-A716-446655440000');
        $other = Identifier::fromString('not a uuid');
        $built = $rule->denormalize('{550E8400-E29B-41D4-A716-446655440000}', self::context(['class' => Identifier::class]));

        self::assertNormalizes(self::UUID, $rule, $identifier);
        self::assertNormalizes($other, $rule, $other);
        self::assertDenormalizes($identifier, $rule, $identifier);
        self::assertInstanceOf(Identifier::class, $built);
        self::assertSame(self::UUID, $built->value);
        self::assertDenormalizes('nope', $rule, 'nope', ['class' => Identifier::class]);
        self::assertSame('object.uuid', $rule->name());
    }

    #[Test]
    #[Group('fail-closed')]
    public function uuidClassesNeedAStaticFromString(): void
    {
        foreach ([stdClass::class, Address::class, 'Missing\\Uuid'] as $class) {
            self::assertRefused(new UuidRule(), ['class' => $class], NormalizerCode::InvalidRuleParameter, 'must be a class with a public static fromString().', denormalize: true);
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function aDateWithANulByteIsLeftAsItIs(): void
    {
        foreach (["\0", "28/11/2026\0", "\x0028/11/2026"] as $hostile) {
            self::assertDenormalizes($hostile, new DateTimeRule(), $hostile, ['format' => 'd/m/Y']);
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function privateAndProtectedStateIsNeverRead(): void
    {
        $account = new class {
            public string $name = 'Ana';

            protected string $role = 'admin';

            private string $token = 's3cr3t';

            public function token(): string
            {
                return $this->token;
            }
        };

        self::assertNormalizes(['name' => 'Ana'], new ObjectToArrayRule(), $account);
    }
}
