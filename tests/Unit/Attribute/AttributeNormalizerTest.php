<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Attribute;

use KaririCode\Normalizer\Attribute\Normalize;
use KaririCode\Normalizer\Core\AttributeNormalizer;
use KaririCode\Normalizer\Provider\NormalizerServiceProvider;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(AttributeNormalizer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(Normalize::class)]
final class AttributeNormalizerTest extends TestCase
{
    public function testNormalizeObject(): void
    {
        $dto = new class () {
            #[Normalize('datetime')]
            public \DateTimeImmutable $created;

            #[Normalize('bool_to_string')]
            public bool $active = true;

            public string $untouched = 'keep';
        };
        $dto->created = new \DateTimeImmutable('2025-02-28T12:00:00+00:00');

        $normalizer = new NormalizerServiceProvider()->createAttributeNormalizer();
        $result = $normalizer->normalize($dto);

        $this->assertIsString($result['created']);
        $this->assertStringContainsString('2025-02-28', $result['created']);
        $this->assertSame('true', $result['active']);
        $this->assertArrayNotHasKey('untouched', $result);
    }

    public function testDenormalizeToObject(): void
    {
        $normalizer = new NormalizerServiceProvider()->createAttributeNormalizer();

        $data = ['created' => '2025-02-28T12:00:00+00:00', 'active' => 'true'];

        $object = $normalizer->denormalize($data, DenormTestDto::class);

        $this->assertInstanceOf(\DateTimeImmutable::class, $object->created);
        $this->assertTrue($object->active);
    }
}

class DenormTestDto
{
    #[Normalize('datetime')]
    public ?\DateTimeImmutable $created = null;

    #[Normalize('bool_to_string')]
    public string|bool $active = '';
}
