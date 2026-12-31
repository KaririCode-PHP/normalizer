<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Support;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Core\DataPath;

// ── Support: InputOfRule ─────────────────────────────────────────────
// Writes what the input has under another field.
// ─────────────────────────────────────────────────────────────────────

final readonly class InputOfRule implements NormalizationRule
{
    public function __construct(private string $field) {}

    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        return DataPath::value($context->data, $this->field);
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        return $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'test.input_of';
    }
}
