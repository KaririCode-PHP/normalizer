<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Support;

// ── Support: Suit ────────────────────────────────────────────────────
// A pure enum: its cases have names and no values.
// ─────────────────────────────────────────────────────────────────────

enum Suit
{
    case Hearts;
    case Spades;
}
