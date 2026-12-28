<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Integration;

use KaririCode\Contract\Processor\Processor;
use KaririCode\Normalizer\Core\NormalizerEngine;
use KaririCode\Normalizer\Exception\UnsupportedInputException;

// ── Integration: NormalizationProcessor ──────────────────────────────
// A normalization step for kariricode/processor-pipeline and other contract consumers.
// ─────────────────────────────────────────────────────────────────────

/**
 * Normalizes an array of fields against a fixed rule map behind the
 * kariricode/contract Processor port and returns the normalized copy: the
 * step before serialization, where dates, enums and objects become plain
 * values.
 *
 * Preconditions: the input is an array of fields; anything else throws
 * UnsupportedInputException.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none beyond the engine's observer.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Normalizer\Core\NormalizerEngine;
 * use KaririCode\Normalizer\Integration\NormalizationProcessor;
 *
 * $step = new NormalizationProcessor(new NormalizerEngine(), [
 *     'paidAt' => [['datetime', ['format' => 'Y-m-d']]],
 * ]);
 *
 * $order = $step->process(['paidAt' => new DateTimeImmutable('2026-03-10 14:30:00'), 'total' => 1990]);
 *
 * assert($order === ['paidAt' => '2026-03-10', 'total' => 1990]);
 * ```
 *
 * References: kariricode/contract Processor; ADR-006.
 *
 * @api
 */
final readonly class NormalizationProcessor implements Processor
{
    /**
     * @param array<array-key, mixed> $fieldRules field path => list of rule definitions
     */
    public function __construct(
        private NormalizerEngine $engine,
        private array $fieldRules,
    ) {}

    /**
     * @return array<array-key, mixed>
     */
    #[\Override]
    public function process(mixed $input): array
    {
        if (!is_array($input)) {
            throw UnsupportedInputException::notAnArray(get_debug_type($input));
        }

        return $this->engine->normalize($input, $this->fieldRules)->converted;
    }
}
