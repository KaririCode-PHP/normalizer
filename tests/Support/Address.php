<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Support;

// ── Support: Address ─────────────────────────────────────────────────
// Public state through the constructor, private and protected beside it.
// ─────────────────────────────────────────────────────────────────────

final class Address
{
    private string $note = 'internal';

    protected int $revision = 1;

    /** @var list<string> */
    public array $tags;

    public function __construct(public string $street, public string $city = 'Crato', string ...$tags)
    {
        $this->tags = array_values($tags);
    }

    public function note(): string
    {
        return $this->note . $this->revision;
    }
}
