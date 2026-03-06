<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Configuration;

use KaririCode\Normalizer\Configuration\NormalizerConfiguration;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(NormalizerConfiguration::class)]
final class NormalizerConfigurationTest extends TestCase
{
    public function testDefaults(): void
    {
        $config = new NormalizerConfiguration();

        $this->assertSame(10, $config->maxDepth);
        $this->assertFalse($config->skipNullValues);
        $this->assertTrue($config->preserveKeys);
    }

    public function testCustomValues(): void
    {
        $config = new NormalizerConfiguration(
            maxDepth: 5,
            skipNullValues: true,
            preserveKeys: false,
        );

        $this->assertSame(5, $config->maxDepth);
        $this->assertTrue($config->skipNullValues);
        $this->assertFalse($config->preserveKeys);
    }
}
