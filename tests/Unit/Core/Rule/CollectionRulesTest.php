<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core\Rule;

use KaririCode\Normalizer\Exception\NormalizerCode;
use KaririCode\Normalizer\Core\Rule\Collection\CompactRule;
use KaririCode\Normalizer\Core\Rule\Collection\SortKeysRule;
use KaririCode\Normalizer\Core\Rule\Collection\UniqueValuesRule;
use KaririCode\Normalizer\Tests\Support\Plan;
use KaririCode\Normalizer\Tests\Support\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Random\Engine\Mt19937;
use Random\Randomizer;
use stdClass;

// ── Unit: CollectionRulesTest ────────────────────────────────────────
// Sorted keys, unique values, compact arrays.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(SortKeysRule::class)]
#[CoversClass(UniqueValuesRule::class)]
#[CoversClass(CompactRule::class)]
final class CollectionRulesTest extends RuleTestCase
{
    #[Test]
    public function mapsAreSortedByKeyBytes(): void
    {
        $rule = new SortKeysRule();
        $map = ['b' => 1, 'a' => 2, 'c' => ['z' => 1, 'y' => 2]];

        self::assertNormalizes(['a' => 2, 'b' => 1, 'c' => ['z' => 1, 'y' => 2]], $rule, $map);
        self::assertNormalizes(['a' => 2, 'b' => 1, 'c' => ['y' => 2, 'z' => 1]], $rule, $map, ['recursive' => true]);
        self::assertNormalizes([10 => 'x', 9 => 'y', 'B' => 'w', 'a' => 'z'], $rule, ['a' => 'z', 9 => 'y', 'B' => 'w', 10 => 'x']);
        self::assertNormalizes([1 => 'a', 2 => 'b'], $rule, [2 => 'b', 1 => 'a']);
        self::assertNormalizes(['a' => ['b' => ['c' => 1, 'd' => 2], 'e' => 3]], $rule, ['a' => ['e' => 3, 'b' => ['d' => 2, 'c' => 1]]], ['recursive' => true]);
        self::assertSame('collection.sort_keys', $rule->name());
    }

    #[Test]
    public function listsKeepTheirOrder(): void
    {
        $rule = new SortKeysRule();

        self::assertNormalizes(['c', 'a', 'b'], $rule, ['c', 'a', 'b'], ['recursive' => true]);
        self::assertNormalizes([['a' => 2, 'b' => 1], ['c']], $rule, [['b' => 1, 'a' => 2], ['c']], ['recursive' => true]);
        self::assertNormalizes([['b' => 1, 'a' => 2]], $rule, [['b' => 1, 'a' => 2]]);
        self::assertNormalizes('text', $rule, 'text', ['recursive' => true]);
        self::assertDenormalizes(['b' => 1, 'a' => 2], $rule, ['b' => 1, 'a' => 2], ['recursive' => true]);
        self::assertRefused($rule, ['recursive' => 'yes'], NormalizerCode::InvalidRuleParameter, 'must be a boolean, string given.');
    }

    /** PHP refuses a recursion through its own functions, such as array_map(), at some thousand levels. */
    #[Test]
    public function keysAreSortedAtAnyDepth(): void
    {
        $data = ['b' => 1, 'a' => 2];

        for ($level = 0; $level < 20_000; ++$level) {
            $data = [$data];
        }

        $sorted = (new SortKeysRule())->normalize($data, self::context(['recursive' => true]));

        for ($level = 0; $level < 20_000; ++$level) {
            $sorted = is_array($sorted) ? $sorted[0] ?? null : null;
        }

        self::assertSame(['a' => 2, 'b' => 1], $sorted);
    }

    #[Test]
    public function anArrayWithoutRowsToSortIsNoChange(): void
    {
        $list = ['x', NAN];

        self::assertNormalizes($list, new SortKeysRule(), $list, ['recursive' => true]);
    }

    /** What `foreach ($rows as &$row)` leaves behind without `unset($row)`. */
    #[Test]
    #[Group('fail-closed')]
    public function sortingKeysLeavesTheRowsOfTheCallerAsTheyAre(): void
    {
        $rows = [['b' => 1, 'a' => ['d' => 2, 'c' => 3]]];
        $kept = json_encode($rows);
        $row = &$rows[0];

        self::assertNormalizes([['a' => ['c' => 3, 'd' => 2], 'b' => 1]], new SortKeysRule(), $rows, ['recursive' => true]);

        self::assertSame($kept, json_encode([$row]));
    }

    #[Test]
    public function repeatedValuesAreDroppedComparingStrictly(): void
    {
        $rule = new UniqueValuesRule();
        $object = new stdClass();
        $equal = new stdClass();

        self::assertNormalizes([1, '1', 1.0, true, null], $rule, [1, '1', 1.0, 1, '1', true, true, null, null]);
        self::assertNormalizes([false, 0, '', '0'], $rule, [false, false, 0, '', '0', 0]);
        self::assertNormalizes([5, 'int:5', 'i5', true, 'bool:true', null, 'null:NULL', 1.5, 'float:1.5'], $rule, [5, 'int:5', 'i5', true, 'bool:true', null, 'null:NULL', 1.5, 'float:1.5', 5, true, null, 1.5]);
        self::assertNormalizes([0.0, 0.1, 0.30000000000000004, 0.3], $rule, [0.0, -0.0, 0.1, 0.1, 0.1 + 0.2, 0.3]);
        self::assertNormalizes([INF, -INF], $rule, [INF, INF, -INF]);
        self::assertNormalizes([[1], ['1'], [1, 2], ['a' => 1]], $rule, [[1], [1], ['1'], [1, 2], ['a' => 1], ['a' => 1]]);
        self::assertNormalizes([$object, $equal], $rule, [$object, $object, $equal]);
        self::assertNormalizes(['x', 'y'], $rule, ['x', 'x', 'y']);
        self::assertNormalizes(['a' => 1, 'c' => 2], $rule, ['a' => 1, 'b' => 1, 'c' => 2]);
        self::assertNormalizes([2 => 'x', 5 => 'y'], $rule, [2 => 'x', 4 => 'x', 5 => 'y']);
        self::assertNormalizes([], $rule, []);
        self::assertNormalizes('x', $rule, 'x');
        self::assertSame('collection.unique_values', $rule->name());
    }

    #[Test]
    public function repeatedArraysKeepTheirKeyOrderAndObjectIdentity(): void
    {
        $rule = new UniqueValuesRule();
        $first = static fn(): int => 1;
        $second = static fn(): int => 1;
        $a = ['fn' => $first, 'values' => [0.0, 1]];
        $b = ['fn' => $second, 'values' => [0.0, 1]];
        $c = ['fn' => $first, 'values' => [0.0, '1']];
        $d = ['values' => [0.0, 1], 'fn' => $first];

        self::assertNormalizes([$a, $b, $c, $d], $rule, [$a, $b, $c, $d, $a, ['fn' => $first, 'values' => [-0.0, 1]]]);
    }

    /** Specification §19.3: in a list of any length, the values kept are those that a comparison one by one keeps. */
    #[Test]
    public function theValuesKeptAreThoseThatAStrictComparisonKeeps(): void
    {
        foreach (range(1, 60) as $seed) {
            $random = new Randomizer(new Mt19937($seed));
            $list = array_map(static fn(): mixed => self::randomValue($random, 0), range(0, $random->getInt(0, 300)));

            // In every second list, all values are arrays that begin alike.
            if ($seed % 2 === 0) {
                $list = array_map(static fn(mixed $value): array => [...array_fill(0, 20, 0), $value], $list);
            }

            $expected = [];

            foreach ($list as $value) {
                if (!in_array(needle: $value, haystack: $expected, strict: true)) {
                    $expected[] = $value;
                }
            }

            self::assertSame($expected, (new UniqueValuesRule())->normalize($list, self::context()), 'seed ' . $seed);
        }
    }

    #[Test]
    public function arraysOfALongListAreToldApartAtEveryLevel(): void
    {
        $object = new stdClass();
        $rows = array_map(static fn(int $id): array => ['id' => $id], range(1, 100));
        $kept = [
            ...$rows,
            ['a' => ['b' => ['c' => 1]]], ['a' => ['b' => ['c' => '1']]], ['a' => ['b' => ['c' => 1.0]]], ['a' => ['b' => ['d' => 1]]], ['a' => ['b' => []], 'c' => 1],
            ['a' => ['b' => ['x' => 1, 'y' => 2]]], ['a' => ['b' => ['y' => 2, 'x' => 1]]],
            ['a' => [$object]], ['a' => [new stdClass()]],
        ];

        self::assertNormalizes($kept, new UniqueValuesRule(), [...$kept, ...$kept]);
    }

    /** The hash of an array covers its first 20 values. More arrays than ten with the same ones are told apart by a longer hash. */
    #[Test]
    public function arraysThatBeginAlikeAreToldApart(): void
    {
        $rows = array_map(static fn(int $id): array => [...range(1, 200), $id], range(1, 120));

        self::assertNormalizes($rows, new UniqueValuesRule(), [...$rows, ...$rows]);
    }

    /** A comparison one by one would follow the array into itself, which PHP refuses with an Error. */
    #[Test]
    #[Group('fail-closed')]
    public function theArraysOfALongListAreNotComparedOneByOne(): void
    {
        $loop = [];
        $loop['self'] = &$loop;
        $list = [...range(1, 99), ['self' => ['id' => 1]], $loop];

        $unique = (new UniqueValuesRule())->normalize($list, self::context());

        self::assertIsArray($unique);
        self::assertCount(101, $unique);
    }

    /** Multiples of a power of two share a place in PHP's own hash tables, so a key that a client can predict makes them quadratic (CWE-407). */
    #[Test]
    #[Group('fail-closed')]
    public function valuesThatCollideInPhpTakeNoLongerThanOthers(): void
    {
        $ordinary = self::shortestTime(range(1, 16_384));
        $colliding = self::shortestTime(range(0, 16_383 * 16_384, 16_384));

        // Texts of the same length made of these two pairs have one hash in PHP, also with a secret in front of each.
        $texts = self::shortestTime(array_map(static fn(int $number): string => strtr(sprintf('%014b', $number), ['0' => 'Ez', '1' => 'FY']), range(0, 16_383)));

        // About the same, and fifty to a hundred times as long with the values as keys.
        self::assertLessThan(20 * $ordinary, $colliding);
        self::assertLessThan(20 * $ordinary, $texts);
    }

    #[Test]
    #[Group('fail-closed')]
    public function arraysThatBeginAlikeTakeNotMuchLongerThanOthers(): void
    {
        $ordinary = self::shortestTime(array_map(static fn(int $id): array => [$id, ...range(1, 20)], range(1, 4_000)));
        $alike = self::shortestTime(array_map(static fn(int $id): array => [...range(1, 20), $id], range(1, 4_000)));

        // Up to three times as long, and thirty times when only the first values were hashed.
        self::assertLessThan(10 * $ordinary, $alike);
    }

    #[Test]
    public function aRepeatedResourceIsDroppedInAListOfAnyLength(): void
    {
        $open = tmpfile();
        $other = tmpfile();

        self::assertNormalizes([$open, $other], new UniqueValuesRule(), [$open, $other, $open]);
        self::assertNormalizes([...range(1, 100), $open, $other], new UniqueValuesRule(), [...range(1, 100), $open, $other, $open]);
        self::assertIsResource($open);
        fclose($open);
        self::assertNormalizes([...range(1, 100), $open, $other], new UniqueValuesRule(), [...range(1, 100), $open, $other, $open]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function anArrayThatHoldsItselfHasAnEnd(): void
    {
        $loop = ['id' => 1];
        $loop['self'] = &$loop;
        $list = [...range(1, 100), $loop];

        $unique = (new UniqueValuesRule())->normalize($list, self::context());

        self::assertIsArray($unique);
        self::assertCount(101, $unique);
    }

    #[Test]
    public function nanNeverRepeats(): void
    {
        $short = (new UniqueValuesRule())->normalize([NAN, NAN, 1.5], self::context());
        $long = (new UniqueValuesRule())->normalize([...range(1, 100), NAN, NAN], self::context());

        self::assertIsArray($short);
        self::assertCount(3, $short);
        self::assertIsArray($long);
        self::assertCount(102, $long);
    }

    #[Test]
    public function uniqueValuesAreNotUndone(): void
    {
        self::assertDenormalizes(['x', 'x'], new UniqueValuesRule(), ['x', 'x']);
    }

    #[Test]
    public function nullAndEmptyStringsAreDropped(): void
    {
        $rule = new CompactRule();

        self::assertNormalizes(['a', 'b', 0, '0', false, [], ' '], $rule, ['a', null, '', 'b', 0, '0', false, [], ' ']);
        self::assertNormalizes(['b' => 'x'], $rule, ['a' => null, 'b' => 'x', 'c' => '']);
        self::assertNormalizes([1 => 'x'], $rule, [0 => null, 1 => 'x', 3 => null]);
        self::assertNormalizes([['x' => null]], $rule, [['x' => null], null]);
        self::assertNormalizes(null, $rule, null);
        self::assertDenormalizes(['a', null], $rule, ['a', null]);
        self::assertSame('collection.compact', $rule->name());
    }

    /**
     * The best of three, in nanoseconds.
     *
     * @param list<mixed> $list
     */
    private static function shortestTime(array $list): int
    {
        $times = [];

        foreach (range(1, 3) as $ignored) {
            $start = hrtime(true);
            (new UniqueValuesRule())->normalize($list, self::context());
            $times[] = hrtime(true) - $start;
        }

        return (int) min($times);
    }

    /** Few different values, so that they repeat, at up to three levels. */
    private static function randomValue(Randomizer $random, int $depth): mixed
    {
        return match ($random->getInt(0, $depth < 3 ? 9 : 5)) {
            0 => $random->getInt(0, 2),
            1 => (string) $random->getInt(0, 2),
            2 => $random->getInt(0, 2) / 2,
            3 => null,
            4 => -0.0,
            5 => Plan::cases()[$random->getInt(0, 1)],
            default => array_combine(
                $random->pickArrayKeys(['a' => 0, 'b' => 0, 'c' => 0], 2),
                [self::randomValue($random, $depth + 1), self::randomValue($random, $depth + 1)],
            ),
        };
    }
}
