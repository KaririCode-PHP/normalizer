<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core;

use KaririCode\Normalizer\Attribute\Normalize;
use KaririCode\Normalizer\Core\NormalizeAttributeHandler;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(NormalizeAttributeHandler::class)]
final class NormalizeAttributeHandlerTest extends TestCase
{
    public function testHandleAttributeWithNonNormalizeAttributeReturnsNull(): void
    {
        $handler = new NormalizeAttributeHandler();
        $otherAttr = new class () extends \stdClass {};
        $result = $handler->handleAttribute('field', $otherAttr, 'value');

        $this->assertNull($result);
        $this->assertSame([], $handler->getFieldRules());
        $this->assertSame([], $handler->getProcessedPropertyValues());
    }

    public function testHandleAttributeCollectsRules(): void
    {
        $handler = new NormalizeAttributeHandler();
        $attr = new Normalize('bool_to_string', 'int_to_string');

        $handler->handleAttribute('active', $attr, true);

        $this->assertSame(['bool_to_string', 'int_to_string'], $handler->getFieldRules()['active']);
        $this->assertSame(['active' => true], $handler->getProcessedPropertyValues());
    }

    public function testHandleAttributeMultipleCallsOnSameProperty(): void
    {
        $handler = new NormalizeAttributeHandler();

        $handler->handleAttribute('field', new Normalize('rule_a'), 'val');
        $handler->handleAttribute('field', new Normalize('rule_b'), 'val');

        $this->assertSame(['rule_a', 'rule_b'], $handler->getFieldRules()['field']);
    }

    public function testGetProcessingResultMessagesReturnsEmpty(): void
    {
        $this->assertSame([], new NormalizeAttributeHandler()->getProcessingResultMessages());
    }

    public function testGetProcessingResultErrorsReturnsEmpty(): void
    {
        $this->assertSame([], new NormalizeAttributeHandler()->getProcessingResultErrors());
    }

    public function testWithTargetReturnsClone(): void
    {
        $handler = new NormalizeAttributeHandler();
        $clone = $handler->withTarget(new \stdClass());

        $this->assertNotSame($handler, $clone);
        $this->assertInstanceOf(NormalizeAttributeHandler::class, $clone);
    }

    public function testApplyChangesWritesToObject(): void
    {
        $dto = new class () {
            public string $name = '';
        };

        $handler = new NormalizeAttributeHandler();
        $handler->setProcessedValues(['name' => 'Walmir']);
        $handler->applyChanges($dto);

        $this->assertSame('Walmir', $dto->name);
    }

    public function testApplyChangesSilentlySkipsMissingProperty(): void
    {
        $dto = new class () {}; // no properties

        $handler = new NormalizeAttributeHandler();
        $handler->setProcessedValues(['nonexistent' => 'value']);

        // Must not throw
        $handler->applyChanges($dto);
        $this->assertTrue(true); // reached here without exception
    }
}
