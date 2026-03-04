<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Rule\Format;

use KaririCode\Normalizer\Core\NormalizationContextImpl;
use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Rule\Format\{SnakeCaseKeysRule, CamelCaseKeysRule, PrefixKeysRule};
use PHPUnit\Framework\TestCase;

final class FormatRulesTest extends TestCase
{
    private function ctx(array $params = []): NormalizationContext
    {
        return NormalizationContextImpl::create()->withField('test')->withParameters($params);
    }

    public function testSnakeCaseKeysNormalize(): void
    {
        $result = (new SnakeCaseKeysRule())->normalize(
            ['firstName' => 'A', 'lastName' => 'B', 'phoneNumber' => 'C'],
            $this->ctx(),
        );
        $this->assertSame(['first_name' => 'A', 'last_name' => 'B', 'phone_number' => 'C'], $result);
    }

    public function testSnakeCaseKeysDenormalize(): void
    {
        $result = (new SnakeCaseKeysRule())->denormalize(
            ['first_name' => 'A', 'last_name' => 'B'],
            $this->ctx(),
        );
        $this->assertSame(['firstName' => 'A', 'lastName' => 'B'], $result);
    }

    public function testCamelCaseKeysNormalize(): void
    {
        $result = (new CamelCaseKeysRule())->normalize(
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
}
