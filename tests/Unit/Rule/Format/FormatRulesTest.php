<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Rule\Format;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Core\NormalizationContextImpl;
use KaririCode\Normalizer\Rule\Format\{CamelCaseKeysRule, PrefixKeysRule, SnakeCaseKeysRule};
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(SnakeCaseKeysRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(CamelCaseKeysRule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(PrefixKeysRule::class)]
final class FormatRulesTest extends TestCase
{
    private function ctx(array $params = []): NormalizationContext
    {
        return NormalizationContextImpl::create()->withField('test')->withParameters($params);
    }

    public function testSnakeCaseKeysNormalize(): void
    {
        $result = new SnakeCaseKeysRule()->normalize(
            ['firstName' => 'A', 'lastName' => 'B', 'phoneNumber' => 'C'],
            $this->ctx(),
        );
        $this->assertSame(['first_name' => 'A', 'last_name' => 'B', 'phone_number' => 'C'], $result);
    }

    public function testSnakeCaseKeysDenormalize(): void
    {
        $result = new SnakeCaseKeysRule()->denormalize(
            ['first_name' => 'A', 'last_name' => 'B'],
            $this->ctx(),
        );
        $this->assertSame(['firstName' => 'A', 'lastName' => 'B'], $result);
    }

    public function testCamelCaseKeysNormalize(): void
    {
        $result = new CamelCaseKeysRule()->normalize(
            ['first_name' => 'A', 'last_name' => 'B'],
            $this->ctx(),
        );
        $this->assertSame(['firstName' => 'A', 'lastName' => 'B'], $result);
    }

    public function testPrefixKeysNormalizeDenormalize(): void
    {
        $rule = new PrefixKeysRule();
        $ctx = $this->ctx(['prefix' => 'data_']);
        $normalized = $rule->normalize(['id' => 1, 'name' => 'A'], $ctx);
        $this->assertSame(['data_id' => 1, 'data_name' => 'A'], $normalized);

        $denormalized = $rule->denormalize($normalized, $ctx);
        $this->assertSame(['id' => 1, 'name' => 'A'], $denormalized);
    }

    // ── Denormalize / supports coverage ──

    public function testCamelCaseKeysDenormalize(): void
    {
        // CamelCaseKeys denormalize: camelCase keys → snake_case
        $result = new CamelCaseKeysRule()->denormalize(
            ['firstName' => 'A', 'lastName' => 'B'],
            $this->ctx(),
        );
        $this->assertSame(['first_name' => 'A', 'last_name' => 'B'], $result);
    }

    public function testSnakeCaseKeysNonArrayPassthrough(): void
    {
        $rule = new SnakeCaseKeysRule();
        $this->assertSame('str', $rule->normalize('str', $this->ctx()));
        $this->assertSame('str', $rule->denormalize('str', $this->ctx()));
    }

    public function testSnakeCaseKeysSupports(): void
    {
        $rule = new SnakeCaseKeysRule();
        $this->assertTrue($rule->supportsNormalization(['a' => 1], $this->ctx()));
        $this->assertFalse($rule->supportsNormalization('str', $this->ctx()));
        $this->assertTrue($rule->supportsDenormalization(['a' => 1], 'array', $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization('str', 'string', $this->ctx()));
    }

    public function testCamelCaseKeysNonArrayPassthrough(): void
    {
        $rule = new CamelCaseKeysRule();
        $this->assertSame('str', $rule->normalize('str', $this->ctx()));
        $this->assertSame('str', $rule->denormalize('str', $this->ctx()));
    }

    public function testCamelCaseKeysSupports(): void
    {
        $rule = new CamelCaseKeysRule();
        $this->assertTrue($rule->supportsNormalization(['a' => 1], $this->ctx()));
        $this->assertFalse($rule->supportsNormalization(42, $this->ctx()));
        $this->assertTrue($rule->supportsDenormalization(['a' => 1], 'array', $this->ctx()));
        $this->assertFalse($rule->supportsDenormalization(42, 'int', $this->ctx()));
    }

    public function testPrefixKeysNonArrayPassthrough(): void
    {
        $rule = new PrefixKeysRule();
        $ctx = $this->ctx(['prefix' => 'usr_']);
        $this->assertSame('str', $rule->normalize('str', $ctx));
        $this->assertSame('str', $rule->denormalize('str', $ctx));
    }

    public function testPrefixKeysSupports(): void
    {
        $rule = new PrefixKeysRule();
        $ctx = $this->ctx(['prefix' => 'usr_']);
        $this->assertTrue($rule->supportsNormalization(['a' => 1], $ctx));
        $this->assertFalse($rule->supportsNormalization('str', $ctx));
        $this->assertTrue($rule->supportsDenormalization(['a' => 1], 'array', $ctx));
        $this->assertFalse($rule->supportsDenormalization('str', 'string', $ctx));
    }

    public function testPrefixKeysEmptyPrefixPassthrough(): void
    {
        $rule = new PrefixKeysRule();
        // empty prefix → array returned unchanged in both directions
        $ctxEmpty = $this->ctx(['prefix' => '']);
        $input = ['name' => 'Walmir'];
        $this->assertSame($input, $rule->normalize($input, $ctxEmpty));
        $this->assertSame($input, $rule->denormalize($input, $ctxEmpty));
    }

    public function testPrefixKeysDenormalizeKeyWithoutPrefix(): void
    {
        $rule = new PrefixKeysRule();
        // key 'name' does not start with 'usr_' → integer key path
        $ctx = $this->ctx(['prefix' => 'usr_']);
        $result = $rule->denormalize(['name' => 'Walmir'], $ctx);
        $this->assertSame(['name' => 'Walmir'], $result);
    }

    public function testGetName(): void
    {
        $this->assertSame('format.snake_case_keys', new SnakeCaseKeysRule()->getName());
        $this->assertSame('format.camel_case_keys', new CamelCaseKeysRule()->getName());
        $this->assertSame('format.prefix_keys', new PrefixKeysRule()->getName());
    }
}
