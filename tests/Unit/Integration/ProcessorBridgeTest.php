<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Integration;

use KaririCode\Normalizer\Integration\ProcessorBridge;
use KaririCode\Normalizer\Provider\NormalizerServiceProvider;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(ProcessorBridge::class)]
final class ProcessorBridgeTest extends TestCase
{
    public function testProcessReturnsBothDataAndResult(): void
    {
        $engine = new NormalizerServiceProvider()->createEngine();
        $bridge = new ProcessorBridge($engine, ['active' => ['bool_to_string']]);

        $output = $bridge->process(['active' => true]);

        $this->assertArrayHasKey('data', $output);
        $this->assertArrayHasKey('result', $output);
        $this->assertSame('true', $output['data']['active']);
    }

    public function testProcessNormalizesMultipleFields(): void
    {
        $engine = new NormalizerServiceProvider()->createEngine();
        $bridge = new ProcessorBridge($engine, [
            'active' => ['bool_to_string'],
            'count' => ['int_to_string'],
        ]);

        $output = $bridge->process(['active' => false, 'count' => 42]);

        $this->assertSame('false', $output['data']['active']);
        $this->assertSame('42', $output['data']['count']);
    }

    public function testProcessWithEmptyData(): void
    {
        $engine = new NormalizerServiceProvider()->createEngine();
        $bridge = new ProcessorBridge($engine, []);

        $output = $bridge->process([]);

        $this->assertSame([], $output['data']);
    }
}
