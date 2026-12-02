<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Support;

// ── Support: Undeclared ──────────────────────────────────────────────
// A class without #[Normalize].
// ─────────────────────────────────────────────────────────────────────

final class Undeclared
{
    public string $name = 'x';
}
