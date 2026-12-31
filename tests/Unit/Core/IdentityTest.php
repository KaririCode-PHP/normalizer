<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core;

use KaririCode\Normalizer\Core\Identity;
use KaririCode\Normalizer\Tests\Support\Plan;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

// ── Unit: IdentityTest ───────────────────────────────────────────────
// Hashes that identical values share, and different ones do not.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(Identity::class)]
final class IdentityTest extends TestCase
{
    #[Test]
    public function differentScalarsAndObjectsHaveDifferentHashes(): void
    {
        $object = new stdClass();
        $open = tmpfile();
        $values = [
            0, '0', 0.0, 0.1, 0.1 + 0.2, 0.3, false, null, '', 'N;', 'i:1;', 1, '1', 1.0, '1.0', true, -1, INF, -INF,
            $object, new stdClass(), spl_object_id($object), Plan::Free, Plan::Pro, $open, tmpfile(), get_resource_id($open),
            // The bits of the second spell what serialize() writes of the first.
            12_345, unpack('E', 'i:12345;')[1] ?? null,
        ];

        self::assertDifferent(array_map(static fn(mixed $value): ?string => Identity::of($value, 'secret'), $values));
    }

    #[Test]
    public function identicalScalarsAndObjectsShareOne(): void
    {
        $object = new stdClass();
        $open = tmpfile();

        foreach ([[$object, $object], [Plan::Pro, Plan::from('pro')], [0.0, -0.0], [1.5, 3 / 2], ['ab', implode(['a', 'b'])], [null, null], [true, true], [$open, $open]] as [$one, $other]) {
            self::assertSame(Identity::of($one, 'secret'), Identity::of($other, 'secret'));
        }
    }

    #[Test]
    public function arraysAndNanHaveNone(): void
    {
        self::assertSame([null, null], array_map(static fn(mixed $value): ?string => Identity::of($value, 'secret'), [[], NAN]));
    }

    #[Test]
    public function aResourceKeepsItsHashWhenItIsClosed(): void
    {
        $file = tmpfile();
        self::assertIsResource($file);
        $open = Identity::of($file, 'secret');
        fclose($file);

        self::assertNotNull($open);
        self::assertSame($open, Identity::of($file, 'secret'));
    }

    /** With 14 digits, the texts of 0.3 and of 0.1 + 0.2 are the same. */
    #[Test]
    public function floatsAreToldApartWhateverSerializePrecisionIs(): void
    {
        $precision = ini_set('serialize_precision', '14');
        self::assertIsString($precision);

        try {
            self::assertNotSame(Identity::of(0.3, 'secret'), Identity::of(0.1 + 0.2, 'secret'));
            self::assertNotSame(self::ofArray([0.3]), self::ofArray([0.1 + 0.2]));
        } finally {
            ini_set('serialize_precision', $precision);
        }
    }

    /** Without the secret, nobody can choose values whose hashes collide in PHP's own hash tables (CWE-407). */
    #[Test]
    #[Group('fail-closed')]
    public function aHashDependsOnTheSecret(): void
    {
        self::assertNotSame(Identity::of(1, 'secret'), Identity::of(1, 'another'));
        self::assertNotSame(Identity::ofArray([1], 'secret', 1), Identity::ofArray([1], 'another', 1));
    }

    #[Test]
    public function differentArraysHaveDifferentHashes(): void
    {
        $object = new stdClass();
        $arrays = [
            [], [null], [[]], [[[]]], [[], []], [1], ['1'], [1.0], [true], [1, 2], [2, 1], [1 => 1], ['a' => 1], ['a' => '1'], ['a' => 1, 'b' => 2], ['b' => 2, 'a' => 1],
            [$object], [new stdClass()], [spl_object_id($object)], [Plan::Free], [Plan::Pro], [NAN], ['?'],
            // The same digits, cut into keys and values at other places.
            [1 => 23], [12 => 3], [1 => 1, 11 => 2], [1 => 11, 12 => 2], [1 => 111, 2 => 2], [1 => [23 => 5]], [12 => [3 => 5]], [1 => [2 => [3 => 5]]], [123 => 5],
            // The same values at other levels.
            ['a' => ['b' => 1]], ['a' => [], 'b' => 1], ['a' => ['b' => []]], ['a' => [], 'b' => []], ['a' => ['b' => ['c' => 1]]], ['a' => ['b' => ['c' => '1']]], ['a' => ['b' => [], 'c' => 1]], ['a' => ['b' => []], 'c' => 1],
            // Arrays that only their first or their last bracket tells apart, and texts that look like the next key and value.
            [0 => [0 => 1]], [0 => 0, 1 => []], [[1], 2], [[1, 1 => 2]], ['a' => 'b', 'c' => 'd'], ['a' => 'b";s:1:"c";s:1:"d'], ['a' => 'b";s:1:"c";s:1:"d";'],
        ];

        self::assertDifferent(array_map(self::ofArray(...), $arrays));
    }

    #[Test]
    public function identicalArraysShareOne(): void
    {
        $object = new stdClass();
        $make = static fn(): array => ['id' => 1, 'object' => $object, 'plan' => Plan::Pro, 'rows' => [['total' => 0.0, 'note' => null], []]];
        $reference = 1;

        self::assertSame(self::ofArray($make()), self::ofArray($make()));
        self::assertSame(self::ofArray(['total' => 0.0]), self::ofArray(['total' => -0.0]));
        self::assertSame(self::ofArray([1]), self::ofArray([&$reference]));
    }

    #[Test]
    public function aHashCoversSoManyValuesOfAllLevels(): void
    {
        self::assertNotSame(Identity::ofArray([1, 2, 'x'], 'secret', 3), Identity::ofArray([1, 2, 'y'], 'secret', 3));
        self::assertSame(Identity::ofArray([1, 2, 3, 'x'], 'secret', 3), Identity::ofArray([1, 2, 3, 'y'], 'secret', 3));
        self::assertNotSame(Identity::ofArray(['list' => [1, 'x']], 'secret', 3), Identity::ofArray(['list' => [1, 'y']], 'secret', 3));
        self::assertSame(Identity::ofArray(['list' => [1, 2, 'x']], 'secret', 3), Identity::ofArray(['list' => [1, 2, 'y']], 'secret', 3));
        self::assertSame(Identity::ofArray(['list' => [1, 2], 'last' => 'x'], 'secret', 3), Identity::ofArray(['list' => [1, 2], 'last' => 'y'], 'secret', 3));
    }

    #[Test]
    #[Group('fail-closed')]
    public function anArrayThatHoldsItselfHasAnEnd(): void
    {
        $loop = ['id' => 1];
        $loop['self'] = &$loop;
        $wide = ['id' => 2];
        $wide['left'] = &$wide;
        $wide['right'] = &$wide;

        self::assertDifferent([self::ofArray($loop), self::ofArray($wide)]);
    }

    /**
     * @param array<array-key, mixed> $items
     */
    private static function ofArray(array $items): string
    {
        return Identity::ofArray($items, 'secret', 10_000);
    }

    /**
     * @param list<string|null> $hashes
     */
    private static function assertDifferent(array $hashes): void
    {
        self::assertNotContains(null, $hashes);
        self::assertCount(count($hashes), array_unique($hashes));
    }
}
