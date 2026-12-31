<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Support;

use DateTimeImmutable;

// ── Support: Order ───────────────────────────────────────────────────
// An object whose values need rules of their own.
// ─────────────────────────────────────────────────────────────────────

final readonly class Order
{
    public function __construct(public int $id, public DateTimeImmutable $paidAt) {}
}
