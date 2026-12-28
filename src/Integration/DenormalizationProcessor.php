<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Integration;

use KaririCode\Contract\Processor\Processor;
use KaririCode\Normalizer\Core\NormalizerEngine;
use KaririCode\Normalizer\Exception\UnsupportedInputException;

// ── Integration: DenormalizationProcessor ────────────────────────────
// A denormalization step: plain values back into dates, enums and objects.
// ─────────────────────────────────────────────────────────────────────

/**
 * Denormalizes an array of fields against a fixed rule map behind the
 * kariricode/contract Processor port and returns the converted copy: the
 * step after deserialization, where text becomes dates, enum cases and
 * objects again. The rule map is the one NormalizationProcessor uses; its
 * rules run backwards.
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
 * use KaririCode\Normalizer\Integration\DenormalizationProcessor;
 *
 * $step = new DenormalizationProcessor(new NormalizerEngine(), ['paidAt' => ['datetime']]);
 *
 * $order = $step->process(['paidAt' => '2026-03-10T14:30:00.000000+00:00']);
 *
 * assert($order['paidAt'] instanceof DateTimeImmutable);
 * assert($order['paidAt']->format('d/m/Y H:i') === '10/03/2026 14:30');
 * ```
 *
 * References: kariricode/contract Processor; ADR-006.
 *
 * @api
 */
final readonly class DenormalizationProcessor implements Processor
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

        return $this->engine->denormalize($input, $this->fieldRules)->converted;
    }
}
