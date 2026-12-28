<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Contract;

// ── Contract: NormalizationRule ──────────────────────────────────────
// One conversion between a typed value and its plain form, both ways.
// ─────────────────────────────────────────────────────────────────────

/**
 * Converts a value into its plain form (normalize: a date into text, an
 * enum case into its value, keys into another case) and back
 * (denormalize), and names itself for the record of changes. A rule
 * returns values it does not handle, or cannot convert without loss,
 * unchanged instead of throwing, so rules chain safely; it never fails
 * because of the input. A rule whose conversion has no inverse (sorting,
 * removing duplicates) returns the value unchanged on the way back.
 * Rules hold no state between calls: whatever varies per use comes in
 * the context's parameters.
 *
 * Preconditions: both methods receive any value, including null; for
 * the values a rule converts, denormalize(normalize($v)) gives $v back
 * unless the rule documents otherwise.
 *
 * Thread-safety: implementations must be stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Normalizer\Contract\NormalizationContext;
 * use KaririCode\Normalizer\Contract\NormalizationRule;
 * use KaririCode\Normalizer\Core\NormalizerEngine;
 *
 * $cents = new class implements NormalizationRule {
 *     public function normalize(mixed $value, NormalizationContext $context): mixed
 *     {
 *         return is_int($value) ? number_format($value / 100, 2, '.', '') : $value;
 *     }
 *
 *     public function denormalize(mixed $value, NormalizationContext $context): mixed
 *     {
 *         return is_numeric($value) ? (int) round((float) $value * 100) : $value;
 *     }
 *
 *     public function name(): string
 *     {
 *         return 'custom.cents';
 *     }
 * };
 *
 * $engine = new NormalizerEngine();
 * $plain = $engine->normalize(['total' => 1990], ['total' => [$cents]])->converted;
 *
 * assert($plain === ['total' => '19.90']);
 * assert($engine->denormalize($plain, ['total' => [$cents]])->get('total') === 1990);
 * ```
 *
 * References: ADR-001; ADR-002; SPEC-001 §3.
 *
 * @api
 */
interface NormalizationRule
{
    public function normalize(mixed $value, NormalizationContext $context): mixed;

    public function denormalize(mixed $value, NormalizationContext $context): mixed;

    public function name(): string;
}
