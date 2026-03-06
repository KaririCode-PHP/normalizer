<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Event;

use KaririCode\Normalizer\Result\NormalizationResult;

/**
 * @package  KaririCode\Normalizer\Event
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class NormalizationCompletedEvent
{
    public function __construct(public NormalizationResult $result, public float $durationMs, public float $timestamp = 0)
    {
    }
}
