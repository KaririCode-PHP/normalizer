<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Event;

final readonly class NormalizationStartedEvent
{
    public function __construct(public array $fields, public float $timestamp = 0) {}
}
