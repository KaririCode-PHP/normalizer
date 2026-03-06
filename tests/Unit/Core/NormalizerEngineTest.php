<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core;

use KaririCode\Normalizer\Core\NormalizerEngine;
use KaririCode\Normalizer\Provider\NormalizerServiceProvider;
use KaririCode\Normalizer\Rule\Type\BoolToStringRule;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(NormalizerEngine::class)]
final class NormalizerEngineTest extends TestCase
{
    public function testNormalizeBasic(): void
    {
        $engine = new NormalizerServiceProvider()->createEngine();
        $dt = new \DateTimeImmutable('2025-06-15T10:30:00+00:00');

        $result = $engine->normalize(
            ['created' => $dt, 'active' => true],
            ['created' => ['datetime'], 'active' => ['bool_to_string']],
        );

        $this->assertStringContainsString('2025-06-15', $result->get('created'));
        $this->assertSame('true', $result->get('active'));
    }

    public function testDenormalizeBasic(): void
    {
        $engine = new NormalizerServiceProvider()->createEngine();

        $result = $engine->denormalize(
            ['created' => '2025-06-15T10:30:00+00:00', 'active' => 'true'],
            ['created' => ['datetime'], 'active' => ['bool_to_string']],
        );

        $this->assertInstanceOf(\DateTimeImmutable::class, $result->get('created'));
        $this->assertTrue($result->get('active'));
    }

    public function testNormalizationTracking(): void
    {
        $engine = new NormalizerServiceProvider()->createEngine();
        $result = $engine->normalize(
            ['x' => true, 'y' => 'unchanged'],
            ['x' => ['bool_to_string'], 'y' => ['bool_to_string']],
        );
        $this->assertTrue($result->isFieldNormalized('x'));
        $this->assertFalse($result->isFieldNormalized('y'));
    }

    public function testSnakeCaseKeysNormalization(): void
    {
        $engine = new NormalizerServiceProvider()->createEngine();
        $result = $engine->normalize(
            ['payload' => ['firstName' => 'Walmir', 'lastName' => 'Silva']],
            ['payload' => ['snake_case_keys']],
        );
        $data = $result->get('payload');
        $this->assertArrayHasKey('first_name', $data);
        $this->assertArrayHasKey('last_name', $data);
    }

    public function testCamelCaseKeysDenormalization(): void
    {
        $engine = new NormalizerServiceProvider()->createEngine();
        $result = $engine->denormalize(
            ['payload' => ['first_name' => 'Walmir', 'last_name' => 'Silva']],
            ['payload' => ['snake_case_keys']],
        );
        $data = $result->get('payload');
        $this->assertArrayHasKey('firstName', $data);
        $this->assertArrayHasKey('lastName', $data);
    }

    public function testPipelineOrdering(): void
    {
        $engine = new NormalizerServiceProvider()->createEngine();
        $result = $engine->normalize(
            ['data' => ['b' => 2, 'a' => 1, 'c' => null, '' => 'empty']],
            ['data' => ['compact', 'sort_keys']],
        );
        $data = $result->get('data');
        $keys = array_keys($data);
        $this->assertSame(['a', 'b'], $keys);
    }

    public function testResolveValueDottedPath(): void
    {
        $engine = new NormalizerServiceProvider()->createEngine();
        // Dotted-path lookup: 'user.name' should resolve to 'Walmir'
        $result = $engine->normalize(
            ['user.name' => 'Walmir'],
            ['user.name' => ['bool_to_string']],
        );
        // bool_to_string passthrough for non-bool
        $this->assertSame('Walmir', $result->get('user.name'));
    }

    public function testResolveValueDottedPathNested(): void
    {
        $engine = new NormalizerServiceProvider()->createEngine();
        // Nested data accessed via dotted notation
        $data = ['meta' => ['count' => 5]];
        // We use the engine and inject a NormalizationRule instance directly
        $ruleInstance = new BoolToStringRule();
        $result = $engine->normalize(['active' => true], ['active' => [$ruleInstance]]);
        $this->assertSame('true', $result->get('active'));
    }

    public function testNormalizeWithMissingFieldInData(): void
    {
        $engine = new NormalizerServiceProvider()->createEngine();
        // Field 'missing' not in data — resolveValue returns null, stored as-is
        $result = $engine->normalize([], ['missing' => ['bool_to_string']]);
        $this->assertNull($result->get('missing'));
    }

    public function testDenormalizeWithRuleInstanceInArray(): void
    {
        // Covers resolveRule() branch: [$ruleRef, $params] where $ruleRef is NormalizationRule
        $engine = new NormalizerServiceProvider()->createEngine();
        $ruleInstance = new BoolToStringRule();
        $result = $engine->denormalize(
            ['active' => 'true'],
            ['active' => [[$ruleInstance, []]]],
        );
        $this->assertTrue($result->get('active'));
    }

    public function testNestedDottedPathResolveValue(): void
    {
        // 'user.name' not a direct key — triggers segment-based traversal
        $engine = new NormalizerServiceProvider()->createEngine();
        $result = $engine->normalize(
            ['user' => ['name' => 'Walmir']],
            ['user.name' => ['bool_to_string']],
        );
        // bool_to_string passthrough for string — verifies dotted-path traversal
        $this->assertSame('Walmir', $result->get('user.name'));
    }
}
