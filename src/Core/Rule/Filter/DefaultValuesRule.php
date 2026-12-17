<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Filter;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

// ── Rule: DefaultValuesRule ──────────────────────────────────────────
// The keys a map lacks, filled from defaults, both ways.
// ─────────────────────────────────────────────────────────────────────

/**
 * Adds to an array the entries of 'defaults' whose keys it lacks, after
 * its own, in both directions. A key the array has keeps its value, null
 * included. Other values are returned unchanged.
 *
 * Preconditions: 'defaults' is an array.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['options' => [['default_values', ['defaults' => ['locale' => 'pt_BR', 'page_size' => 20]]]]]
 *
 * References: ADR-002; SPEC-002 §5.
 *
 * @internal
 */
final readonly class DefaultValuesRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        $defaults = $context->arrayParameter('defaults');

        return is_array($value) ? $value + $defaults : $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        return $this->normalize($value, $context);
    }

    #[\Override]
    public function name(): string
    {
        return 'filter.default_values';
    }
}
