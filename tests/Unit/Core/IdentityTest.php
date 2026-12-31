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
// Texts that identical values share, and different ones do not.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(Identity::class)]
final class IdentityTest extends TestCase
{
    #[Test]
    public function differentScalarsAndObjectsHaveDifferentTexts(): void
    {
        $object = new stdClass();
        $values = [0, '0', 0.0, 0.1, 0.1 + 0.2, 0.3, false, null, '', 'NULL', 'false', 1, '1', 1.0, '1.0', true, INF, -INF, $object, new stdClass(), spl_object_id($object), 'object:' . spl_object_id($object), Plan::Free, Plan::Pro];

        self::assertDifferent(array_map(Identity::of(...), $values));
    }

    #[Test]
    public function identicalScalarsAndObjectsShareOne(): void
    {
        $object = new stdClass();

        self::assertSame(Identity::of($object), Identity::of($object));
        self::assertSame(Identity::of(Plan::Pro), Identity::of(Plan::from('pro')));
        self::assertSame(Identity::of(0.0), Identity::of(-0.0));
        self::assertSame(Identity::of(1.5), Identity::of(3 / 2));
        self::assertSame(['1', "'1'", '1.0', 'true', 'NULL'], array_map(Identity::of(...), [1, '1', 1.0, true, null]));
    }

    #[Test]
    public function arraysResourcesAndNanHaveNone(): void
    {
        $open = fopen('php://memory', 'r');
        self::assertIsResource($open);

        self::assertSame([null, null, null], array_map(Identity::of(...), [[], $open, NAN]));
        fclose($open);
    }

    #[Test]
    public function differentArraysHaveDifferentTexts(): void
    {
        $object = new stdClass();
        $arrays = [
            [], [null], [[]], [[[]]], [[], []], [1], ['1'], [1.0], [true], [1, 2], [2, 1], [1 => 1], ['a' => 1], ['a' => '1'], ['a' => 1, 'b' => 2], ['b' => 2, 'a' => 1],
            [$object], [new stdClass()], [spl_object_id($object)], [Plan::Free], [Plan::Pro], [NAN], ['?'],
            // The same digits, cut into keys and values at other places.
            [1 => 23], [12 => 3], [1 => 1, 11 => 2], [1 => 11, 12 => 2], [1 => 111, 2 => 2], [1 => [23 => 5]], [12 => [3 => 5]], [1 => [2 => [3 => 5]]], [123 => 5],
            // The same values at other levels.
            ['a' => ['b' => 1]], ['a' => [], 'b' => 1], ['a' => ['b' => []]], ['a' => [], 'b' => []], ['a' => ['b' => ['c' => 1]]], ['a' => ['b' => ['c' => '1']]], ['a' => ['b' => [], 'c' => 1]], ['a' => ['b' => []], 'c' => 1],
        ];

        self::assertDifferent(array_map(Identity::ofArray(...), $arrays));
    }

    #[Test]
    public function identicalArraysShareOne(): void
    {
        $object = new stdClass();
        $make = static fn(): array => ['id' => 1, 'object' => $object, 'plan' => Plan::Pro, 'rows' => [['total' => 0.0, 'note' => null], []]];
        $reference = 1;

        self::assertSame(Identity::ofArray($make()), Identity::ofArray($make()));
        self::assertSame(Identity::ofArray(['total' => 0.0]), Identity::ofArray(['total' => -0.0]));
        self::assertSame(Identity::ofArray([1]), Identity::ofArray([&$reference]));
    }

    #[Test]
    public function aTextCoversTenThousandValuesOfAllLevels(): void
    {
        self::assertNotSame(Identity::ofArray([...range(1, 9_999), 'x']), Identity::ofArray([...range(1, 9_999), 'y']));
        self::assertSame(Identity::ofArray([...range(1, 10_000), 'x']), Identity::ofArray([...range(1, 10_000), 'y']));
        self::assertNotSame(Identity::ofArray(['list' => [...range(1, 9_998), 'x']]), Identity::ofArray(['list' => [...range(1, 9_998), 'y']]));
        self::assertSame(Identity::ofArray(['list' => [...range(1, 9_999), 'x']]), Identity::ofArray(['list' => [...range(1, 9_999), 'y']]));
        self::assertSame(Identity::ofArray(['list' => range(1, 9_999), 'last' => 'x']), Identity::ofArray(['list' => range(1, 9_999), 'last' => 'y']));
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

        self::assertDifferent([Identity::ofArray($loop), Identity::ofArray($wide)]);
    }

    /**
     * @param list<string|null> $texts
     */
    private static function assertDifferent(array $texts): void
    {
        self::assertNotContains(null, $texts);
        self::assertCount(count($texts), array_unique($texts));
    }
}
