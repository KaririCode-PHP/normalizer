<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Support;

use Stringable;

// ── Support: Identifier ──────────────────────────────────────────────
// A UUID value object, built by fromString().
// ─────────────────────────────────────────────────────────────────────

final readonly class Identifier implements Stringable
{
    private function __construct(public string $value) {}

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->value;
    }
}
