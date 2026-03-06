<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core;

use KaririCode\Normalizer\Result\FieldNormalization;
use KaririCode\Normalizer\Result\NormalizationResult;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(NormalizationResult::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(FieldNormalization::class)]
final class NormalizationResultTest extends TestCase
{
    public function testBasicGetters(): void
    {
        $result = new NormalizationResult(['name' => 'Walmir'], ['name' => 'walmir']);
        $this->assertSame(['name' => 'Walmir'], $result->getOriginalData());
        $this->assertSame(['name' => 'walmir'], $result->getNormalizedData());
        $this->assertSame('walmir', $result->get('name'));
        $this->assertNull($result->get('missing'));
    }

    public function testWasNormalized(): void
    {
        $changed = new NormalizationResult(['x' => 1], ['x' => 2]);
        $unchanged = new NormalizationResult(['x' => 1], ['x' => 1]);
        $this->assertTrue($changed->wasNormalized());
        $this->assertFalse($unchanged->wasNormalized());
    }

    public function testIsFieldNormalized(): void
    {
        $result = new NormalizationResult(['x' => 1], ['x' => 2, 'y' => 3]);
        $this->assertTrue($result->isFieldNormalized('x'));
        $this->assertTrue($result->isFieldNormalized('y')); // new key not in original
    }

    public function testIsFieldNormalizedFalse(): void
    {
        $result = new NormalizationResult(['x' => 1], ['x' => 1]);
        $this->assertFalse($result->isFieldNormalized('x'));
    }

    public function testNormalizedFields(): void
    {
        $result = new NormalizationResult(['a' => 1, 'b' => 2], ['a' => 99, 'b' => 2]);
        $this->assertSame(['a'], $result->normalizedFields());
    }

    public function testSetNormalizedValue(): void
    {
        $result = new NormalizationResult(['x' => 1], ['x' => 1]);
        $result->setNormalizedValue('x', 42);
        $this->assertSame(42, $result->get('x'));
    }

    public function testAddNormalizationAndGetters(): void
    {
        $result = new NormalizationResult(['x' => 'a'], ['x' => 'B']);
        $norm = new FieldNormalization('x', 'upper_case', 'a', 'B');
        $result->addNormalization($norm);

        $this->assertCount(1, $result->getNormalizations());
        $this->assertSame([$norm], $result->normalizationsFor('x'));
        $this->assertSame([], $result->normalizationsFor('missing'));
        $this->assertSame(1, $result->normalizationCount());
    }

    public function testNormalizationCountZero(): void
    {
        $result = new NormalizationResult(['x' => 'same'], ['x' => 'same']);
        // Add a normalization where before === after (not actually normalized)
        $result->addNormalization(new FieldNormalization('x', 'upper_case', 'same', 'same'));
        $this->assertSame(0, $result->normalizationCount());
    }

    public function testMerge(): void
    {
        $r1 = new NormalizationResult(['a' => 1], ['a' => 2]);
        $r1->addNormalization(new FieldNormalization('a', 'rule', 1, 2));

        $r2 = new NormalizationResult(['b' => 3], ['b' => 4]);
        $r2->addNormalization(new FieldNormalization('b', 'rule', 3, 4));

        $merged = $r1->merge($r2);
        $this->assertSame(['a' => 1, 'b' => 3], $merged->getOriginalData());
        $this->assertSame(['a' => 2, 'b' => 4], $merged->getNormalizedData());
        $this->assertCount(2, $merged->getNormalizations());
    }
}
