<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Support;

use DateTimeImmutable;
use KaririCode\Normalizer\Attribute\Normalize;

// ── Support: Customer ────────────────────────────────────────────────
// A readonly DTO normalized through #[Normalize].
// ─────────────────────────────────────────────────────────────────────

final readonly class Customer
{
    /**
     * @param list<string> $tags
     */
    public function __construct(
        #[Normalize('uuid')]
        public string $id = '00000000-0000-0000-0000-000000000000',
        #[Normalize]
        public string $name = '',
        #[Normalize(['datetime', ['timezone' => 'UTC']])]
        public DateTimeImmutable $since = new DateTimeImmutable('2026-01-01T00:00:00+00:00'),
        #[Normalize(['enum', ['enum_class' => Plan::class]])]
        public Plan $plan = Plan::Free,
        #[Normalize('compact', 'unique_values')]
        public array $tags = [],
        #[Normalize(['null_to_default', ['default' => '']])]
        public ?string $nickname = null,
        #[Normalize('int_to_string')]
        public int $age = 0,
        public string $passwordHash = '',
    ) {}
}
