<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Support;

use KaririCode\Normalizer\Attribute\Normalize;
use ValueError;

// ── Support: Guarded ─────────────────────────────────────────────────
// A property whose set hook refuses some values.
// ─────────────────────────────────────────────────────────────────────

final class Guarded
{
    #[Normalize('int_to_string')]
    public int $quantity = 1 {
        set(int $value) {
            $this->quantity = $value >= 0 ? $value : throw new ValueError('A quantity cannot be negative.');
        }
    }
}
