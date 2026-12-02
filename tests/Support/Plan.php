<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Support;

// ── Support: Plan ────────────────────────────────────────────────────
// A string-backed enum.
// ─────────────────────────────────────────────────────────────────────

enum Plan: string
{
    case Free = 'free';
    case Pro = 'pro';
}
