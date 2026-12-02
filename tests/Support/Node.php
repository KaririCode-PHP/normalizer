<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Support;

// ── Support: Node ────────────────────────────────────────────────────
// An object graph that can loop back on itself.
// ─────────────────────────────────────────────────────────────────────

final class Node
{
    public ?Node $next = null;

    /** @var list<Node|string|list<Node>> */
    public array $children = [];

    public function __construct(public string $name) {}
}
