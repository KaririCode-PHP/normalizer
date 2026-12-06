<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Support;

use KaririCode\Normalizer\Attribute\Normalize;

// ── Support: Draft ───────────────────────────────────────────────────
// A target whose typed properties are not initialized.
// ─────────────────────────────────────────────────────────────────────

final class Draft
{
    public static string $kind = 'draft';

    #[Normalize('int_to_string')]
    public int $count;

    #[Normalize]
    public string $title;

    public int $views;
}
