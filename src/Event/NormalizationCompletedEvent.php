<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Event;

use KaririCode\Normalizer\Result\NormalizationResult;

final readonly class NormalizationCompletedEvent
{
    public function __construct(public NormalizationResult $result, public float $durationMs, public float $timestamp = 0) {}
}
