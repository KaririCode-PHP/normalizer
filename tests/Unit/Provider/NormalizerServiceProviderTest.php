<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Provider;

use KaririCode\Normalizer\Configuration\NormalizerConfiguration;
use KaririCode\Normalizer\Core\AttributeNormalizer;
use KaririCode\Normalizer\Provider\NormalizerServiceProvider;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(NormalizerServiceProvider::class)]
final class NormalizerServiceProviderTest extends TestCase
{
    private const EXPECTED_ALIASES = [
        'datetime', 'enum', 'object_to_array', 'uuid',
        'bool_to_string', 'int_to_string', 'float_to_string', 'null_to_default',
        'sort_keys', 'unique_values', 'compact',
        'snake_case_keys', 'camel_case_keys', 'prefix_keys',
        'whitelist_keys', 'blacklist_keys', 'default_values',
    ];

    public function testRegistersAll17Aliases(): void
    {
        $registry = new NormalizerServiceProvider()->createRegistry();
        $this->assertCount(17, $registry->aliases());
        foreach (self::EXPECTED_ALIASES as $alias) {
            $this->assertTrue($registry->has($alias), "Missing alias: {$alias}");
        }
    }

    public function testCreateAttributeNormalizerWithConfiguration(): void
    {
        $config = new NormalizerConfiguration(maxDepth: 5, skipNullValues: true);
        $normalizer = new NormalizerServiceProvider()->createAttributeNormalizer($config);
        $this->assertInstanceOf(AttributeNormalizer::class, $normalizer);
    }
}
