<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core\Rule;

use KaririCode\Normalizer\Exception\NormalizerCode;
use KaririCode\Normalizer\Core\Rule\Type\BoolToStringRule;
use KaririCode\Normalizer\Core\Rule\Type\FloatToStringRule;
use KaririCode\Normalizer\Core\Rule\Type\IntToStringRule;
use KaririCode\Normalizer\Core\Rule\Type\NullToDefaultRule;
use KaririCode\Normalizer\Tests\Support\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

// ── Unit: TypeRulesTest ──────────────────────────────────────────────
// Booleans, integers, floats and null to text, and back.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(BoolToStringRule::class)]
#[CoversClass(IntToStringRule::class)]
#[CoversClass(FloatToStringRule::class)]
#[CoversClass(NullToDefaultRule::class)]
final class TypeRulesTest extends RuleTestCase
{
    #[Test]
    public function booleansBecomeTwoWords(): void
    {
        $rule = new BoolToStringRule();
        $portuguese = ['true_value' => 'sim', 'false_value' => 'não'];

        self::assertRoundTrip(true, 'true', $rule);
        self::assertRoundTrip(false, 'false', $rule);
        self::assertRoundTrip(true, 'sim', $rule, $portuguese);
        self::assertRoundTrip(false, 'não', $rule, $portuguese);
        self::assertRoundTrip(false, '', $rule, ['false_value' => '']);
        self::assertNormalizes('true', $rule, 'true');
        self::assertNormalizes(1, $rule, 1);
        self::assertNormalizes(null, $rule, null);
        self::assertSame('type.bool_to_string', $rule->name());
    }

    #[Test]
    public function theWordsAreReadIgnoringCase(): void
    {
        $rule = new BoolToStringRule();

        self::assertDenormalizes(true, $rule, 'TRUE');
        self::assertDenormalizes(false, $rule, 'False');
        self::assertDenormalizes(true, $rule, 'SIM', ['true_value' => 'sim', 'false_value' => 'não']);
        self::assertDenormalizes(false, $rule, 'NÃO', ['true_value' => 'sim', 'false_value' => 'não']);
        self::assertDenormalizes(true, $rule, 'sí', ['true_value' => 'SÍ', 'false_value' => 'NÃO']);
        self::assertDenormalizes(false, $rule, 'não', ['true_value' => 'SÍ', 'false_value' => 'NÃO']);
        self::assertDenormalizes('yes', $rule, 'yes');
        self::assertDenormalizes('', $rule, '');
        self::assertDenormalizes(1, $rule, 1);
        self::assertDenormalizes(true, $rule, true);
        self::assertDenormalizes(null, $rule, null);
    }

    #[Test]
    public function theTwoWordsMustDiffer(): void
    {
        $rule = new BoolToStringRule();
        $same = ['true_value' => 'Sim', 'false_value' => 'SIM'];

        self::assertRefused($rule, $same, NormalizerCode::InvalidRuleParameter, 'must be a word other than true_value, ignoring case.');
        self::assertRefused($rule, $same, NormalizerCode::InvalidRuleParameter, 'must be a word other than true_value, ignoring case.', denormalize: true);
        self::assertRefused($rule, ['true_value' => 'FALSE'], NormalizerCode::InvalidRuleParameter, 'must be a word other than true_value, ignoring case.');
        self::assertRefused($rule, ['true_value' => 'ça', 'false_value' => 'ÇA'], NormalizerCode::InvalidRuleParameter, 'must be a word other than true_value, ignoring case.');
        self::assertRefused($rule, ['true_value' => 'ÇA', 'false_value' => 'ça'], NormalizerCode::InvalidRuleParameter, 'must be a word other than true_value, ignoring case.');
        self::assertRefused($rule, ['true_value' => 1], NormalizerCode::InvalidRuleParameter, 'must be a string, int given.');
        self::assertRefused($rule, ['false_value' => true], NormalizerCode::InvalidRuleParameter, 'must be a string, bool given.', denormalize: true);
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function integers(): iterable
    {
        yield 'positive' => [42, '42'];
        yield 'negative' => [-7, '-7'];
        yield 'zero' => [0, '0'];
        yield 'the largest' => [PHP_INT_MAX, '9223372036854775807'];
        yield 'the smallest' => [PHP_INT_MIN, '-9223372036854775808'];
    }

    #[Test]
    #[DataProvider('integers')]
    public function integersRoundTripThroughDecimal(int $value, string $plain): void
    {
        self::assertRoundTrip($value, $plain, new IntToStringRule());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function notDecimalIntegers(): iterable
    {
        yield 'a leading zero' => ['042'];
        yield 'a plus sign' => ['+42'];
        yield 'a space before' => [' 42'];
        yield 'a space after' => ['42 '];
        yield 'an exponent' => ['4.2e1'];
        yield 'a fraction' => ['42.0'];
        yield 'negative zero' => ['-0'];
        yield 'empty' => [''];
        yield 'past the largest int' => ['9223372036854775808'];
        yield 'below the smallest int' => ['-9223372036854775809'];
        yield 'text' => ['12abc'];
        yield 'a float' => [4.0];
        yield 'true' => [true];
        yield 'null' => [null];
    }

    #[Test]
    #[DataProvider('notDecimalIntegers')]
    #[Group('fail-closed')]
    public function onlyTheDecimalFormOfAnIntReadsBack(mixed $value): void
    {
        $rule = new IntToStringRule();

        self::assertDenormalizes($value, $rule, $value);
        self::assertNormalizes($value, $rule, $value);
        self::assertSame('type.int_to_string', $rule->name());
    }

    /**
     * @return iterable<string, array{float, string}>
     */
    public static function floats(): iterable
    {
        yield 'a tenth' => [0.1, '0.1'];
        yield 'integral' => [3.0, '3.0'];
        yield 'negative' => [-2.5, '-2.5'];
        yield 'a sum that is not 0.3' => [0.1 + 0.2, '0.30000000000000004'];
        yield 'large' => [1.0E25, '1.0E+25'];
        yield 'small' => [1.0E-7, '1.0E-7'];
        yield 'a third' => [1 / 3, '0.3333333333333333'];
        yield 'the largest' => [PHP_FLOAT_MAX, '1.7976931348623157E+308'];
        yield 'the smallest positive' => [PHP_FLOAT_MIN, '2.2250738585072014E-308'];
    }

    #[Test]
    #[DataProvider('floats')]
    public function floatsRoundTripWithoutLosingADigit(float $value, string $plain): void
    {
        $default = ini_set('serialize_precision', '14');
        self::assertIsString($default);

        try {
            foreach (['14', '17', '-1'] as $precision) {
                ini_set('serialize_precision', $precision);
                self::assertRoundTrip($value, $plain, new FloatToStringRule());
            }
        } finally {
            ini_set('serialize_precision', $default);
        }
    }

    #[Test]
    public function negativeZeroKeepsItsSign(): void
    {
        $rule = new FloatToStringRule();
        $read = $rule->denormalize('-0.0', self::context());

        self::assertNormalizes('-0.0', $rule, -0.0);
        self::assertIsFloat($read);
        self::assertSame('-0.0', var_export($read, true));
    }

    #[Test]
    public function precisionRoundsHalfAwayFromZero(): void
    {
        $rule = new FloatToStringRule();

        self::assertNormalizes('12.50', $rule, 12.5, ['precision' => 2]);
        self::assertNormalizes('1.01', $rule, 1.005, ['precision' => 2]);
        self::assertNormalizes('3', $rule, 2.5, ['precision' => 0]);
        self::assertNormalizes('-3', $rule, -2.5, ['precision' => 0]);
        self::assertNormalizes('1234567.89', $rule, 1234567.891, ['precision' => 2]);
        self::assertNormalizes('10000000000000000905969664', $rule, 1.0E25, ['precision' => 0]);
        self::assertDenormalizes(12.5, $rule, '12.50', ['precision' => 2]);
        self::assertRefused($rule, ['precision' => -1], NormalizerCode::InvalidRuleParameter, 'must be an integer of 0 or more.');
        self::assertRefused($rule, ['precision' => '2'], NormalizerCode::InvalidRuleParameter, 'must be an integer, string given.');
    }

    #[Test]
    public function infiniteValuesAndOtherTypesAreLeftAsTheyAre(): void
    {
        $rule = new FloatToStringRule();
        $nan = $rule->normalize(NAN, self::context());

        self::assertNormalizes(INF, $rule, INF);
        self::assertNormalizes(-INF, $rule, -INF, ['precision' => 2]);
        self::assertIsFloat($nan);
        self::assertNan($nan);
        self::assertNormalizes(5, $rule, 5);
        self::assertNormalizes('1.5', $rule, '1.5');
        self::assertSame('type.float_to_string', $rule->name());
    }

    /**
     * @return iterable<string, array{string, float}>
     */
    public static function decimals(): iterable
    {
        yield 'a fraction without a whole part' => ['.5', 0.5];
        yield 'a point without decimals' => ['5.', 5.0];
        yield 'an integer' => ['5', 5.0];
        yield 'a lowercase exponent' => ['1e3', 1000.0];
        yield 'a negative exponent' => ['-1E-2', -0.01];
        yield 'an exponent with a plus' => ['2.5e+2', 250.0];
    }

    #[Test]
    #[DataProvider('decimals')]
    public function decimalStringsAreReadAsFloats(string $plain, float $value): void
    {
        self::assertDenormalizes($value, new FloatToStringRule(), $plain);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function notDecimals(): iterable
    {
        yield 'a space before' => [' 1.5'];
        yield 'a space after' => ['1.5 '];
        yield 'a comma' => ['1,5'];
        yield 'hexadecimal' => ['0x1A'];
        yield 'an overflow' => ['1e999'];
        yield 'INF' => ['INF'];
        yield 'NAN' => ['NAN'];
        yield 'a plus sign' => ['+1.5'];
        yield 'empty' => [''];
        yield 'a sign alone' => ['-'];
        yield 'a point alone' => ['.'];
        yield 'an exponent alone' => ['e5'];
        yield 'a line break after' => ["1.5\n"];
        yield 'a float' => [1.5];
        yield 'an int' => [5];
    }

    #[Test]
    #[DataProvider('notDecimals')]
    #[Group('fail-closed')]
    public function otherStringsAreNotFloats(mixed $value): void
    {
        self::assertDenormalizes($value, new FloatToStringRule(), $value);
    }

    #[Test]
    public function nullBecomesTheDefaultAndBack(): void
    {
        $rule = new NullToDefaultRule();

        self::assertRoundTrip(null, '', $rule);
        self::assertRoundTrip(null, 'N/A', $rule, ['default' => 'N/A']);
        self::assertRoundTrip(null, 0, $rule, ['default' => 0]);
        self::assertRoundTrip(null, false, $rule, ['default' => false]);
        self::assertRoundTrip(null, 0.0, $rule, ['default' => 0.0]);
        self::assertNormalizes('x', $rule, 'x');
        self::assertNormalizes('', $rule, '', ['default' => 'N/A']);
        self::assertDenormalizes('x', $rule, 'x');
        self::assertDenormalizes('0', $rule, '0', ['default' => 0]);
        self::assertDenormalizes(0, $rule, 0);
        self::assertDenormalizes(null, $rule, null, ['default' => 'N/A']);
        self::assertSame('type.null_to_default', $rule->name());
    }

    #[Test]
    public function theDefaultIsAScalar(): void
    {
        $rule = new NullToDefaultRule();

        self::assertRefused($rule, ['default' => []], NormalizerCode::InvalidRuleParameter, 'must be a string, an integer, a float or a boolean, array given.');
        self::assertRefused($rule, ['default' => null], NormalizerCode::InvalidRuleParameter, 'must be a string, an integer, a float or a boolean, null given.', denormalize: true);
    }
}
