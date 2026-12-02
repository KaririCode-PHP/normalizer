<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Support;

use DateTimeImmutable;

// ── Support: Moment ──────────────────────────────────────────────────
// An application's own date class, a subclass of DateTimeImmutable.
// ─────────────────────────────────────────────────────────────────────

final class Moment extends DateTimeImmutable {}
