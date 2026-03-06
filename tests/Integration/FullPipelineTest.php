<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Integration;

use KaririCode\Normalizer\Core\NormalizerEngine;
use KaririCode\Normalizer\Provider\NormalizerServiceProvider;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(NormalizerEngine::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(NormalizerServiceProvider::class)]
final class FullPipelineTest extends TestCase
{
    public function testAllRulesResolvable(): void
    {
        $registry = new NormalizerServiceProvider()->createRegistry();
        foreach ($registry->aliases() as $alias) {
            $rule = $registry->resolve($alias);
            $this->assertNotEmpty($rule->getName(), "Rule '{$alias}' has empty name.");
        }
    }

    public function testApiResponseNormalization(): void
    {
        $engine = new NormalizerServiceProvider()->createEngine();

        $result = $engine->normalize(
            [
                'user' => ['firstName' => 'Walmir', 'lastName' => 'Silva', 'password' => 'secret'],
                'active' => true,
                'created' => new \DateTimeImmutable('2025-02-28T12:00:00+00:00'),
                'tags' => ['php', 'php', 'arfa', 'php'],
            ],
            [
                'user' => ['snake_case_keys', ['blacklist_keys', ['keys' => ['password']]]],
                'active' => ['bool_to_string'],
                'created' => ['datetime'],
                'tags' => ['unique_values'],
            ],
        );

        $user = $result->get('user');
        $this->assertArrayHasKey('first_name', $user);
        $this->assertArrayNotHasKey('password', $user);
        $this->assertSame('true', $result->get('active'));
        $this->assertIsString($result->get('created'));
        $this->assertSame(['php', 'arfa'], $result->get('tags'));
    }
}
