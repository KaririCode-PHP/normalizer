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
 *     new Pipeline([new DeserializationProcessor($serializer, 'json'), new DenormalizationProcessor($engine, ['createdAt' => ['datetime']])]);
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
