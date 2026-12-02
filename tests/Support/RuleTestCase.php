<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Support;

use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Core\RuleContext;
use KaririCode\Normalizer\Exception\InvalidRuleException;
use KaririCode\Normalizer\Exception\NormalizerCode;
use PHPUnit\Framework\TestCase;

// ── Support: RuleTestCase ────────────────────────────────────────────
// Runs a rule both ways in a context of one field.
// ─────────────────────────────────────────────────────────────────────

abstract class RuleTestCase extends TestCase
{
    /**
     * @param array<string, mixed> $parameters
     */
    protected static function context(array $parameters = []): RuleContext
    {
        return new RuleContext(data: ['field' => 'x'], field: 'field', parameters: $parameters);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    protected static function assertNormalizes(mixed $expected, NormalizationRule $rule, mixed $value, array $parameters = []): void
    {
        self::assertSame($expected, $rule->normalize($value, self::context($parameters)), 'normalize ' . get_debug_type($value));
    }

    /**
     * @param array<string, mixed> $parameters
     */
    protected static function assertDenormalizes(mixed $expected, NormalizationRule $rule, mixed $value, array $parameters = []): void
    {
        self::assertSame($expected, $rule->denormalize($value, self::context($parameters)), 'denormalize ' . get_debug_type($value));
    }

    /**
     * Normalizing gives the plain value and denormalizing it gives the
     * value back.
     *
     * @param array<string, mixed> $parameters
     */
    protected static function assertRoundTrip(mixed $value, mixed $plain, NormalizationRule $rule, array $parameters = []): void
    {
        self::assertNormalizes($plain, $rule, $value, $parameters);
        self::assertDenormalizes($value, $rule, $plain, $parameters);
    }

    /**
     * @param array<string, mixed> $parameters
     * @param non-empty-string     $ending     the end of the message
     */
    protected static function assertRefused(NormalizationRule $rule, array $parameters, NormalizerCode $code, string $ending, bool $denormalize = false, mixed $value = 'value'): void
    {
        try {
            $denormalize ? $rule->denormalize($value, self::context($parameters)) : $rule->normalize($value, self::context($parameters));
        } catch (InvalidRuleException $exception) {
            self::assertSame($code, $exception->errorCode);
            self::assertStringContainsString('field "field"', $exception->getMessage());
            self::assertStringEndsWith($ending, $exception->getMessage());

            return;
        }

        self::fail('The rule accepted a misconfiguration.');
    }
}
