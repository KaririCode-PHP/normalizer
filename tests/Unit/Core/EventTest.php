<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core;

use KaririCode\Normalizer\Event\NormalizationCompletedEvent;
use KaririCode\Normalizer\Event\NormalizationStartedEvent;
use KaririCode\Normalizer\Result\NormalizationResult;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(NormalizationCompletedEvent::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(NormalizationStartedEvent::class)]
final class EventTest extends TestCase
{
    public function testNormalizationCompletedEventProperties(): void
    {
        $result = new NormalizationResult(['x' => 1], ['x' => 2]);
        $event = new NormalizationCompletedEvent($result, 42.5, 1000.0);

        $this->assertSame($result, $event->result);
        $this->assertSame(42.5, $event->durationMs);
        $this->assertSame(1000.0, $event->timestamp);
    }

    public function testNormalizationCompletedEventDefaultTimestamp(): void
    {
        $result = new NormalizationResult([], []);
        $event = new NormalizationCompletedEvent($result, 10.0);

        $this->assertSame(0.0, $event->timestamp);
    }

    public function testNormalizationStartedEventProperties(): void
    {
        $event = new NormalizationStartedEvent(['field_a', 'field_b'], 999.0);

        $this->assertSame(['field_a', 'field_b'], $event->fields);
        $this->assertSame(999.0, $event->timestamp);
    }

    public function testNormalizationStartedEventDefaultTimestamp(): void
    {
        $event = new NormalizationStartedEvent(['x']);

        $this->assertSame(0.0, $event->timestamp);
    }
}
