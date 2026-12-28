<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Contract;

// ── Contract: NormalizationContext ───────────────────────────────────
// What a rule reads besides the value: the field and its parameters.
// ─────────────────────────────────────────────────────────────────────

/**
 * Gives a rule the path of the field it converts, every field of the
 * data being converted, and the parameters of this use of the rule, with
 * readers that check a parameter's type. A parameter that is missing or
 * of the wrong type is the application's mistake: the typed readers
 * throw InvalidRuleException instead of letting a rule cast it.
 *
 * Preconditions: field paths use dots for nesting ("address.city").
 *
 * Thread-safety: immutable; the with methods return copies.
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
 * $money = new class implements NormalizationRule {
 *     public function normalize(mixed $value, NormalizationContext $context): mixed
 *     {
 *         return $context->stringParameter('currency', 'BRL') . ' ' . $value;
 *     }
 *
 *     public function denormalize(mixed $value, NormalizationContext $context): mixed
 *     {
 *         return $value;
 *     }
 *
 *     public function name(): string
 *     {
 *         return 'custom.money';
 *     }
 * };
 *
 * $map = ['total' => [[$money, ['currency' => 'USD']]]];
 * $result = new NormalizerEngine()->normalize(['total' => '19.90'], $map);
 *
 * assert($result->get('total') === 'USD 19.90');
 * ```
 *
 * References: ADR-001; SPEC-001 §4.
 *
 * @api
 */
interface NormalizationContext
{
    public string $field { get; }

    /** @var array<array-key, mixed> */
    public array $data { get; }

    /** @var array<string, mixed> */
    public array $parameters { get; }

    public function withField(string $field): static;

    /**
     * @param array<string, mixed> $parameters
     */
    public function withParameters(array $parameters): static;

    public function hasParameter(string $name): bool;

    public function parameter(string $name, mixed $default = null): mixed;

    public function intParameter(string $name, ?int $default = null): int;

    public function stringParameter(string $name, ?string $default = null): string;

    public function boolParameter(string $name, ?bool $default = null): bool;

    /**
     * @return array<array-key, mixed>
     */
    public function arrayParameter(string $name): array;
}
