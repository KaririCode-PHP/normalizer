<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core\Rule;

use KaririCode\Normalizer\Core\Keys;
use KaririCode\Normalizer\Exception\NormalizerCode;
use KaririCode\Normalizer\Core\Rule\Filter\BlacklistKeysRule;
use KaririCode\Normalizer\Core\Rule\Filter\DefaultValuesRule;
use KaririCode\Normalizer\Core\Rule\Filter\WhitelistKeysRule;
use KaririCode\Normalizer\Core\Rule\Format\CamelCaseKeysRule;
use KaririCode\Normalizer\Core\Rule\Format\PrefixKeysRule;
use KaririCode\Normalizer\Core\Rule\Format\SnakeCaseKeysRule;
use KaririCode\Normalizer\Tests\Support\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

// ── Unit: KeyRulesTest ───────────────────────────────────────────────
// Key cases, prefixes, filters and defaults.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(SnakeCaseKeysRule::class)]
#[CoversClass(CamelCaseKeysRule::class)]
#[CoversClass(PrefixKeysRule::class)]
#[CoversClass(WhitelistKeysRule::class)]
#[CoversClass(BlacklistKeysRule::class)]
#[CoversClass(DefaultValuesRule::class)]
#[CoversClass(Keys::class)]
final class KeyRulesTest extends RuleTestCase
{
    #[Test]
    public function keysGoToSnakeCaseAndBack(): void
    {
        $rule = new SnakeCaseKeysRule();
        $camel = ['userName' => 'ana', 'homeAddress' => ['streetName' => 'x'], 0 => 'zero'];

        self::assertRoundTrip($camel, ['user_name' => 'ana', 'home_address' => ['streetName' => 'x'], 0 => 'zero'], $rule);
        self::assertRoundTrip($camel, ['user_name' => 'ana', 'home_address' => ['street_name' => 'x'], 0 => 'zero'], $rule, ['recursive' => true]);
        self::assertNormalizes(['userName' => 1, 'user_name' => 2], $rule, ['userName' => 1, 'user_name' => 2]);
        self::assertDenormalizes(['userName' => 1, 'user_name' => 2], $rule, ['userName' => 1, 'user_name' => 2]);
        self::assertDenormalizes(['userName' => ['first_name' => 'x']], $rule, ['user_name' => ['first_name' => 'x']]);
        self::assertNormalizes('userName', $rule, 'userName');
        self::assertDenormalizes('user_name', $rule, 'user_name');
        self::assertRefused($rule, ['recursive' => 1], NormalizerCode::InvalidRuleParameter, 'must be a boolean, int given.');
        self::assertRefused($rule, ['recursive' => 1], NormalizerCode::InvalidRuleParameter, 'must be a boolean, int given.', denormalize: true);
        self::assertSame('format.snake_case_keys', $rule->name());
    }

    #[Test]
    public function keysGoToCamelCaseAndBack(): void
    {
        $rule = new CamelCaseKeysRule();
        $snake = ['user_name' => 'ana', 'home_address' => ['street_name' => 'x']];

        self::assertRoundTrip($snake, ['userName' => 'ana', 'homeAddress' => ['street_name' => 'x']], $rule);
        self::assertRoundTrip($snake, ['userName' => 'ana', 'homeAddress' => ['streetName' => 'x']], $rule, ['recursive' => true]);
        self::assertNormalizes(['user_name' => 1, 'userName' => 2], $rule, ['user_name' => 1, 'userName' => 2]);
        self::assertNormalizes(['a' => ['b_c' => 1, 'bC' => 2]], $rule, ['a' => ['b_c' => 1, 'bC' => 2]], ['recursive' => true]);
        self::assertDenormalizes(['user_name' => ['firstName' => 'x']], $rule, ['userName' => ['firstName' => 'x']]);
        self::assertNormalizes(null, $rule, null);
        self::assertDenormalizes(null, $rule, null);
        self::assertRefused($rule, ['recursive' => 'no'], NormalizerCode::InvalidRuleParameter, 'must be a boolean, string given.');
        self::assertRefused($rule, ['recursive' => 'no'], NormalizerCode::InvalidRuleParameter, 'must be a boolean, string given.', denormalize: true);
        self::assertSame('format.camel_case_keys', $rule->name());
    }

    #[Test]
    public function aPrefixGoesOnEveryKeyAndComesOffAgain(): void
    {
        $rule = new PrefixKeysRule();
        $prefix = ['prefix' => 'user_'];

        self::assertRoundTrip(['name' => 'Ana', 0 => 'x'], ['user_name' => 'Ana', 'user_0' => 'x'], $rule, $prefix);
        self::assertRoundTrip(['' => 1], ['user_' => 1], $rule, $prefix);
        self::assertRoundTrip(['name' => ['user_first' => 'A']], ['user_name' => ['user_first' => 'A']], $rule, $prefix);
        self::assertRoundTrip([2 => 'a'], [12 => 'a'], $rule, ['prefix' => '1']);
        self::assertDenormalizes(['name' => 'Ana', 'other' => 1], $rule, ['user_name' => 'Ana', 'other' => 1], $prefix);
        self::assertDenormalizes(['user_name' => 1, 'name' => 2], $rule, ['user_name' => 1, 'name' => 2], $prefix);
        self::assertNormalizes('name', $rule, 'name', $prefix);
        self::assertDenormalizes('user_name', $rule, 'user_name', $prefix);
        self::assertSame('format.prefix_keys', $rule->name());
    }

    #[Test]
    #[Group('fail-closed')]
    public function thePrefixIsANonEmptyString(): void
    {
        $rule = new PrefixKeysRule();

        self::assertRefused($rule, [], NormalizerCode::MissingRuleParameter, 'needs the parameter "prefix".');
        self::assertRefused($rule, ['prefix' => ''], NormalizerCode::InvalidRuleParameter, 'must be a non-empty string.');
        self::assertRefused($rule, ['prefix' => ''], NormalizerCode::InvalidRuleParameter, 'must be a non-empty string.', denormalize: true);
        self::assertRefused($rule, ['prefix' => 1], NormalizerCode::InvalidRuleParameter, 'must be a string, int given.', denormalize: true);
    }

    #[Test]
    public function aWhitelistKeepsOnlyTheKeysItNamesBothWays(): void
    {
        $rule = new WhitelistKeysRule();
        $data = ['id' => 1, 'name' => 'x', 'password' => 'p', 3 => 'z'];
        $keys = ['keys' => ['name', 'id', 3]];

        self::assertNormalizes(['id' => 1, 'name' => 'x', 3 => 'z'], $rule, $data, $keys);
        self::assertDenormalizes(['id' => 1, 'name' => 'x', 3 => 'z'], $rule, $data, $keys);
        self::assertNormalizes([], $rule, $data, ['keys' => []]);
        self::assertNormalizes('x', $rule, 'x', $keys);
        self::assertRefused($rule, [], NormalizerCode::MissingRuleParameter, 'needs the parameter "keys".');
        self::assertRefused($rule, ['keys' => ['a' => 'id']], NormalizerCode::InvalidRuleParameter, 'must be a list of strings and integers, a map given.', denormalize: true);
        self::assertSame('filter.whitelist_keys', $rule->name());
    }

    #[Test]
    public function aBlacklistDropsTheKeysItNamesBothWays(): void
    {
        $rule = new BlacklistKeysRule();
        $data = ['id' => 1, 'password_hash' => 'p', 3 => 'z'];
        $keys = ['keys' => ['password_hash', 3]];

        self::assertNormalizes(['id' => 1], $rule, $data, $keys);
        self::assertDenormalizes(['id' => 1], $rule, $data, $keys);
        self::assertNormalizes($data, $rule, $data, ['keys' => []]);
        self::assertNormalizes(null, $rule, null, $keys);
        self::assertRefused($rule, ['keys' => [null]], NormalizerCode::InvalidRuleParameter, 'must be a list of strings and integers, a list holding null given.');
        self::assertSame('filter.blacklist_keys', $rule->name());
    }

    #[Test]
    public function defaultsFillTheMissingKeysBothWays(): void
    {
        $rule = new DefaultValuesRule();
        $defaults = ['defaults' => ['b' => 2, 'c' => 3]];

        self::assertNormalizes(['a' => 1, 'b' => null, 'c' => 3], $rule, ['a' => 1, 'b' => null], $defaults);
        self::assertDenormalizes(['a' => 1, 'b' => null, 'c' => 3], $rule, ['a' => 1, 'b' => null], $defaults);
        self::assertNormalizes(['b' => 2, 'c' => 3], $rule, [], $defaults);
        self::assertNormalizes('x', $rule, 'x', $defaults);
        self::assertRefused($rule, [], NormalizerCode::MissingRuleParameter, 'needs the parameter "defaults".');
        self::assertRefused($rule, ['defaults' => 'x'], NormalizerCode::InvalidRuleParameter, 'must be an array, string given.', denormalize: true);
        self::assertSame('filter.default_values', $rule->name());
    }

    #[Test]
    #[Group('fail-closed')]
    public function keysTheWhitelistDoesNotNameNeverPass(): void
    {
        $hostile = ['is_admin' => true, 'password' => 'p', 0 => 'x'];

        self::assertDenormalizes([], new WhitelistKeysRule(), $hostile, ['keys' => ['name']]);
        self::assertNormalizes([], new WhitelistKeysRule(), $hostile, ['keys' => ['name']]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function keysThatWouldCollideLeaveTheArrayAsItIs(): void
    {
        $collision = ['userName' => 1, 'user_name' => 2];

        self::assertNormalizes($collision, new SnakeCaseKeysRule(), $collision);
        self::assertDenormalizes($collision, new SnakeCaseKeysRule(), $collision);
        self::assertNormalizes($collision, new CamelCaseKeysRule(), $collision);
        self::assertDenormalizes(['id' => 1, 'user_id' => 2], new PrefixKeysRule(), ['id' => 1, 'user_id' => 2], ['prefix' => 'user_']);
    }
}
