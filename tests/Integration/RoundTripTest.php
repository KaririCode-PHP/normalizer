<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Integration;

use DateTimeImmutable;
use DateTimeZone;
use KaririCode\Normalizer\Core\AttributeNormalizer;
use KaririCode\Normalizer\Core\NormalizerEngine;
use KaririCode\Normalizer\Integration\DenormalizationProcessor;
use KaririCode\Normalizer\Integration\NormalizationProcessor;
use KaririCode\Normalizer\Tests\Support\Address;
use KaririCode\Normalizer\Tests\Support\Customer;
use KaririCode\Normalizer\Tests\Support\Identifier;
use KaririCode\Normalizer\Tests\Support\Order;
use KaririCode\Normalizer\Tests\Support\Plan;
use KaririCode\Normalizer\Tests\Support\ReflectionApplier;
use KaririCode\Normalizer\Tests\Support\ReflectionInspector;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Integration: RoundTripTest ───────────────────────────────────────
// Out to JSON and CSV-ready text, and back, without losing a value.
// ─────────────────────────────────────────────────────────────────────

#[CoversNothing]
final class RoundTripTest extends TestCase
{
    #[Test]
    public function aDtoTravelsAsJsonAndComesBackEqual(): void
    {
        $normalizer = new AttributeNormalizer(new NormalizerEngine(), new ReflectionInspector(), new ReflectionApplier());
        $sent = new Customer(
            id: '550e8400-e29b-41d4-a716-446655440000',
            name: 'José',
            since: new DateTimeImmutable('2026-11-28T10:30:00.250000', new DateTimeZone('UTC')),
            plan: Plan::Pro,
            tags: ['vip', 'beta'],
            nickname: null,
            age: 41,
        );

        $json = json_encode($normalizer->normalize($sent)->converted, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        $received = $normalizer->denormalize(data: $data, target: new Customer())->object;

        self::assertSame('{"id":"550e8400-e29b-41d4-a716-446655440000","name":"José","since":"2026-11-28T10:30:00.250000+00:00","plan":"pro","tags":["vip","beta"],"nickname":"","age":"41"}', $json);
        self::assertEquals($sent, $received);
    }

    #[Test]
    public function aRecordBecomesTextOnlyAndReadsBack(): void
    {
        $engine = new NormalizerEngine();
        $rules = [
            'id' => [['uuid', ['class' => Identifier::class]]],
            'createdAt' => [['datetime', ['timezone' => 'America/Fortaleza']]],
            'plan' => [['enum', ['enum_class' => Plan::class]]],
            'total' => ['float_to_string'],
            'items' => ['int_to_string'],
            'paid' => [['bool_to_string', ['true_value' => 'sim', 'false_value' => 'não']]],
            'coupon' => ['null_to_default'],
            'address' => [['object_to_array', ['class' => Address::class]], ['prefix_keys', ['prefix' => 'address_']]],
            'meta' => [['blacklist_keys', ['keys' => ['internalNote']]], ['snake_case_keys', ['recursive' => true]], ['sort_keys', ['recursive' => true]]],
        ];
        $record = [
            'id' => Identifier::fromString('550e8400-e29b-41d4-a716-446655440000'),
            'createdAt' => new DateTimeImmutable('2026-11-28T10:30:00', new DateTimeZone('America/Fortaleza')),
            'plan' => Plan::Pro,
            'total' => 0.1 + 0.2,
            'items' => 3,
            'paid' => false,
            'coupon' => null,
            'address' => new Address('Rua A', 'Juazeiro do Norte'),
            'meta' => ['sourceChannel' => 'web', 'internalNote' => 'x', 'utm' => ['campaignName' => 'natal']],
        ];

        $plain = (new NormalizationProcessor($engine, $rules))->process($record);
        $back = (new DenormalizationProcessor($engine, $rules))->process($plain);

        self::assertSame([
            'id' => '550e8400-e29b-41d4-a716-446655440000',
            'createdAt' => '2026-11-28T10:30:00.000000-03:00',
            'plan' => 'pro',
            'total' => '0.30000000000000004',
            'items' => '3',
            'paid' => 'não',
            'coupon' => '',
            'address' => ['address_tags' => [], 'address_street' => 'Rua A', 'address_city' => 'Juazeiro do Norte'],
            'meta' => ['source_channel' => 'web', 'utm' => ['campaign_name' => 'natal']],
        ], $plain);
        self::assertEquals(array_replace($record, ['meta' => ['sourceChannel' => 'web', 'utm' => ['campaignName' => 'natal']]]), $back);
        self::assertSame(0.1 + 0.2, $back['total']);
        self::assertSame(Plan::Pro, $back['plan']);
    }

    #[Test]
    public function oneMapWritesAnObjectAndTheDateInsideItAndReadsBothBack(): void
    {
        $engine = new NormalizerEngine();
        $rules = ['order' => [['object_to_array', ['class' => Order::class]]], 'order.paidAt' => ['datetime']];
        $record = ['order' => new Order(id: 7, paidAt: new DateTimeImmutable('2026-12-31T10:00:00+00:00'))];

        $plain = $engine->normalize($record, $rules)->converted;

        self::assertSame(['order' => ['id' => 7, 'paidAt' => '2026-12-31T10:00:00.000000+00:00']], $plain);
        self::assertEquals($record, $engine->denormalize($plain, $rules)->converted);
    }

    /** Specification §19.3: the property for each of the 720 orders of six fields, some of which exist only before or after another one ran. */
    #[Test]
    public function aMapUndoesItselfWhateverTheOrderOfItsFields(): void
    {
        $engine = new NormalizerEngine();
        $rules = [
            'order' => [['object_to_array', ['class' => Order::class]]],
            'order.id' => ['int_to_string'],
            'order.paidAt' => ['datetime'],
            'lines' => [['prefix_keys', ['prefix' => 'line_']]],
            'lines.first.count' => ['int_to_string'],
            'lines.line_first.paid' => ['bool_to_string'],
        ];
        $record = [
            'order' => new Order(id: 7, paidAt: new DateTimeImmutable('2026-12-31T10:00:00+00:00')),
            'lines' => ['first' => ['count' => 2, 'paid' => true], 'second' => ['count' => 3, 'paid' => false]],
        ];
        $written = [];

        foreach (self::orders(array_keys($rules)) as $fields) {
            $map = array_replace(array_flip($fields), $rules);
            $plain = $engine->normalize($record, $map)->converted;
            $written[json_encode($plain, JSON_THROW_ON_ERROR)] = true;

            self::assertSame($fields, array_keys($map));
            self::assertEquals($record, $engine->denormalize($plain, $map)->converted, implode(', ', $fields));
        }

        self::assertGreaterThan(1, count($written), 'the order of the fields is what decides which of them apply');
    }

    /**
     * @param list<string> $fields
     *
     * @return iterable<list<string>> each order of the fields once
     */
    private static function orders(array $fields): iterable
    {
        if ($fields === []) {
            yield [];
        }

        foreach ($fields as $position => $first) {
            foreach (self::orders(array_values(array_diff_key($fields, [$position => $first]))) as $rest) {
                yield [$first, ...$rest];
            }
        }
    }
}
