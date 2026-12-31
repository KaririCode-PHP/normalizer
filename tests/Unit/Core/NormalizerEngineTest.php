<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core;

use DateTimeImmutable;
use KaririCode\Normalizer\Configuration\NormalizerConfiguration;
use KaririCode\Normalizer\Core\InMemoryRuleRegistry;
use KaririCode\Normalizer\Core\NormalizerEngine;
use KaririCode\Normalizer\Core\RuleContext;
use KaririCode\Normalizer\Event\NormalizationCompletedEvent;
use KaririCode\Normalizer\Event\NormalizationStartedEvent;
use KaririCode\Normalizer\Event\Operation;
use KaririCode\Normalizer\Exception\InvalidRuleException;
use KaririCode\Normalizer\Exception\NormalizerCode;
use KaririCode\Normalizer\Core\Result\FieldChange;
use KaririCode\Normalizer\Core\Result\NormalizationResult;
use KaririCode\Normalizer\Core\Rule\Type\IntToStringRule;
use KaririCode\Normalizer\Tests\Support\InputOfRule;
use KaririCode\Normalizer\Tests\Support\Level;
use KaririCode\Normalizer\Tests\Support\Plan;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: NormalizerEngineTest ───────────────────────────────────────
// Rule maps, both directions, results, changes and events.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(NormalizerEngine::class)]
#[CoversClass(NormalizationResult::class)]
#[CoversClass(FieldChange::class)]
#[CoversClass(NormalizationStartedEvent::class)]
#[CoversClass(NormalizationCompletedEvent::class)]
#[CoversClass(NormalizerConfiguration::class)]
#[CoversClass(RuleContext::class)]
final class NormalizerEngineTest extends TestCase
{
    #[Test]
    public function rulesAreNamedByAliasByInstanceAndWithParameters(): void
    {
        $engine = new NormalizerEngine();
        $result = $engine->normalize(
            ['age' => 41, 'paid' => true, 'plan' => Plan::Pro, 'tags' => ['a', 'a'], 'since' => new DateTimeImmutable('2026-11-28T10:00:00+00:00')],
            [
                'age' => [new IntToStringRule()],
                'paid' => [['bool_to_string', ['true_value' => 'yes', 'false_value' => 'no']]],
                'plan' => ['enum'],
                'tags' => [['unique_values']],
                'since' => [[new \KaririCode\Normalizer\Core\Rule\Object\DateTimeRule(), ['format' => 'Y-m-d']]],
            ],
        );

        self::assertSame(['age' => '41', 'paid' => 'yes', 'plan' => 'pro', 'tags' => ['a'], 'since' => '2026-11-28'], $result->converted);
    }

    #[Test]
    public function everyParameterOfADefinitionReachesItsRule(): void
    {
        $engine = new NormalizerEngine();
        $rules = ['paid' => [['bool_to_string', ['true_value' => 'yes', 'false_value' => 'no']]], 'price' => [['float_to_string', ['precision' => 2]]]];

        self::assertSame(['paid' => 'no', 'price' => '12.50'], $engine->normalize(['paid' => false, 'price' => 12.5], $rules)->converted);
    }

    #[Test]
    public function aMissingFieldDoesNotStopTheFieldsAfterIt(): void
    {
        $result = (new NormalizerEngine())->normalize(['b' => 2], ['missing' => ['int_to_string'], 'b' => ['int_to_string']]);

        self::assertSame(['b' => '2'], $result->converted);
    }

    #[Test]
    public function denormalizingRunsAFieldsRulesBackwards(): void
    {
        $engine = new NormalizerEngine();
        $rules = ['level' => [['enum', ['enum_class' => Level::class]], 'int_to_string']];
        $plain = $engine->normalize(['level' => Level::High], $rules)->converted;

        self::assertSame(['level' => '2'], $plain);
        self::assertSame(['level' => Level::High], $engine->denormalize($plain, $rules)->converted);
    }

    #[Test]
    public function nestedFieldsMissingFieldsAndFieldsWithoutRules(): void
    {
        $engine = new NormalizerEngine();
        $data = ['user' => ['age' => 7, 'name' => 'Ana'], 'note' => 3];
        $result = $engine->normalize($data, ['user.age' => ['int_to_string'], 'user.email' => ['compact'], 'missing' => ['int_to_string'], 'note' => []]);

        self::assertSame(['user' => ['age' => '7', 'name' => 'Ana'], 'note' => 3], $result->converted);
        self::assertSame($data, $result->original);
        self::assertSame('7', $result->get('user.age'));
        self::assertNull($result->get('user.email'));
        self::assertTrue($result->wasChanged());
        self::assertTrue($result->isFieldChanged('user.age'));
        self::assertFalse($result->isFieldChanged('note'));
    }

    /**
     * @return iterable<string, array{array<string, list<string>>}>
     */
    public static function mapsOfAFieldAndAFieldInsideIt(): iterable
    {
        yield 'the outer field first' => [['order' => ['sort_keys'], 'order.id' => ['int_to_string']]];
        yield 'the inner field first' => [['order.id' => ['int_to_string'], 'order' => ['sort_keys']]];
    }

    /**
     * @param array<string, list<string>> $rules
     */
    #[DataProvider('mapsOfAFieldAndAFieldInsideIt')]
    #[Test]
    public function aFieldAndAFieldInsideItAreBothConverted(array $rules): void
    {
        $engine = new NormalizerEngine();
        $result = $engine->normalize(['order' => ['b' => 1, 'id' => 7, 'a' => 2]], $rules);

        self::assertSame(['order' => ['a' => 2, 'b' => 1, 'id' => '7']], $result->converted);
        self::assertSame(array_keys($rules), $result->changedFields());
        self::assertSame(['order' => ['a' => 2, 'b' => 1, 'id' => 7]], $engine->denormalize($result->converted, $rules)->converted);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aKeyThatAnEarlierFieldRemovedIsNotPutBack(): void
    {
        $rules = ['user' => [['blacklist_keys', ['keys' => ['pin']]]], 'user.pin' => ['int_to_string']];
        $result = (new NormalizerEngine())->normalize(['user' => ['name' => 'Ana', 'pin' => 1234]], $rules);

        self::assertSame(['user' => ['name' => 'Ana']], $result->converted);
        self::assertSame(['user'], $result->changedFields());
    }

    #[Test]
    public function aFieldInsideAnotherOneIsOptional(): void
    {
        $rules = ['order' => ['int_to_string'], 'order.id' => ['int_to_string']];

        self::assertSame(['order' => '5'], (new NormalizerEngine())->normalize(['order' => 5], $rules)->converted);
        self::assertSame(['order' => '5', 'order.id' => '9'], (new NormalizerEngine())->normalize(['order' => 5, 'order.id' => 9], $rules)->converted);
    }

    #[Test]
    public function theContextHasTheInputWhateverTheFieldsBeforeDid(): void
    {
        $rules = ['order.id' => ['int_to_string'], 'copy' => [new InputOfRule('order.id')]];

        self::assertSame(['order' => ['id' => '7'], 'copy' => 7], (new NormalizerEngine())->normalize(['order' => ['id' => 7], 'copy' => null], $rules)->converted);
    }

    #[Test]
    public function denormalizingRunsTheFieldsFromTheLastToTheFirst(): void
    {
        $result = (new NormalizerEngine())->denormalize(['a' => '1', 'b' => '2'], ['a' => ['int_to_string'], 'b' => ['int_to_string']]);

        self::assertSame(['a' => 1, 'b' => 2], $result->converted);
        self::assertSame(['b', 'a'], $result->changedFields());
    }

    #[Test]
    public function aLiteralDottedKeyIsNotInsideAnotherField(): void
    {
        $data = ['order' => ['id' => 7], 'order.id' => 9, 'orders' => ['id' => 10]];
        $rules = ['order' => ['sort_keys'], 'order.id' => ['int_to_string'], 'orders.id' => ['int_to_string']];
        $engine = new NormalizerEngine();
        $converted = $engine->normalize($data, $rules)->converted;

        self::assertSame(['order' => ['id' => 7], 'order.id' => '9', 'orders' => ['id' => '10']], $converted);
        self::assertSame($data, $engine->denormalize($converted, $rules)->converted);
    }

    #[Test]
    public function aLiteralDottedKeyIsNotTheParentOfANestedField(): void
    {
        $data = ['a.b' => 5, 'a' => ['b' => ['c' => 7]]];
        $rules = ['a.b' => ['int_to_string'], 'a.b.c' => ['int_to_string']];

        self::assertSame(['a.b' => '5', 'a' => ['b' => ['c' => '7']]], (new NormalizerEngine())->normalize($data, $rules)->converted);
    }

    #[Test]
    public function changesAreRecordedPerRuleThatChangedAValue(): void
    {
        $engine = new NormalizerEngine();
        $result = $engine->normalize(['a' => 1, 'b' => 2, 'c' => 'x'], ['a' => ['int_to_string', 'int_to_string'], 'b' => ['int_to_string'], 'c' => ['int_to_string']]);

        self::assertSame(2, $result->changeCount());
        self::assertSame(['a', 'b'], $result->changedFields());
        self::assertEquals([new FieldChange(field: 'a', ruleName: 'type.int_to_string', before: 1, after: '1')], $result->changesFor('a'));
        self::assertSame([], $result->changesFor('c'));
        self::assertSame(['b', 'type.int_to_string', 2, '2'], [$result->changes[1]->field, $result->changes[1]->ruleName, $result->changes[1]->before, $result->changes[1]->after]);
    }

    #[Test]
    public function aFieldChangedByTwoRulesIsListedOnce(): void
    {
        $result = (new NormalizerEngine())->normalize(['tags' => ['x', null, 'x'], 'b' => 2], ['tags' => ['compact', 'unique_values'], 'b' => ['int_to_string']]);

        self::assertSame(['tags', 'b'], $result->changedFields());
        self::assertSame(3, $result->changeCount());
        self::assertEquals([new FieldChange(field: 'b', ruleName: 'type.int_to_string', before: 2, after: '2')], $result->changesFor('b'));
        self::assertSame(['collection.compact', 'collection.unique_values'], array_map(static fn(FieldChange $change): string => $change->ruleName, $result->changesFor('tags')));
    }

    #[Test]
    public function changesAreNotTrackedWhenTheConfigurationSaysSo(): void
    {
        $configuration = new NormalizerConfiguration(trackChanges: false);
        $engine = new NormalizerEngine(configuration: $configuration);
        $result = $engine->normalize(['a' => 1, 'a2' => 2], ['a' => ['int_to_string'], 'a2' => ['int_to_string']]);

        self::assertSame(['a' => '1', 'a2' => '2'], $result->converted);
        self::assertSame([], $result->changes);
        self::assertSame([], $result->changedFields());
        self::assertSame(0, $result->changeCount());
        self::assertTrue($result->wasChanged());
        self::assertSame($configuration, $engine->configuration);
        self::assertTrue((new NormalizerConfiguration())->trackChanges);
    }

    #[Test]
    public function anUnchangedResultSaysSo(): void
    {
        $result = (new NormalizerEngine())->normalize(['a' => 'x'], ['a' => ['int_to_string']]);

        self::assertFalse($result->wasChanged());
        self::assertSame(['a' => 'x'], $result->converted);
        self::assertSame([], (new NormalizationResult(original: [], converted: []))->changes);
    }

    #[Test]
    public function theObserverHearsTheStartAndTheEndOfEachCall(): void
    {
        /** @var list<object> $events */
        $events = [];
        $engine = new NormalizerEngine(observer: static function (object $event) use (&$events): void {
            $events[] = $event;
        });
        $before = microtime(true);
        $engine->normalize(['a' => 1, 'b' => 2], ['a' => ['int_to_string'], 'missing' => []]);
        $engine->denormalize(['a' => '1'], ['a' => ['int_to_string']]);

        self::assertCount(4, $events);
        [$started, $completed, $restarted, $recompleted] = $events;
        self::assertInstanceOf(NormalizationStartedEvent::class, $started);
        self::assertSame(['a', 'missing'], $started->fields);
        self::assertSame(Operation::Normalize, $started->operation);
        self::assertGreaterThanOrEqual($before, $started->timestamp);
        self::assertInstanceOf(NormalizationCompletedEvent::class, $completed);
        self::assertSame(Operation::Normalize, $completed->operation);
        self::assertSame(['a' => '1', 'b' => 2], $completed->result->converted);
        self::assertGreaterThanOrEqual(0.0, $completed->durationMs);
        self::assertLessThan(1000.0, $completed->durationMs);
        self::assertInstanceOf(NormalizationStartedEvent::class, $restarted);
        self::assertSame(Operation::Denormalize, $restarted->operation);
        self::assertInstanceOf(NormalizationCompletedEvent::class, $recompleted);
        self::assertSame(Operation::Denormalize, $recompleted->operation);
        self::assertSame(['a' => 1], $recompleted->result->converted);
    }

    #[Test]
    public function theDefaultRegistryHoldsTheBuiltInRules(): void
    {
        $registry = new InMemoryRuleRegistry();
        $registry->register('int_to_string', new IntToStringRule());

        self::assertCount(17, (new NormalizerEngine())->registry->aliases());
        self::assertSame($registry, (new NormalizerEngine(registry: $registry))->registry);
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, NormalizerCode, non-empty-string}>
     */
    public static function invalidMaps(): iterable
    {
        yield 'rules not a list' => [['a' => 'int_to_string'], NormalizerCode::InvalidRuleDefinition, 'the rules of a field are a list.'];
        yield 'rules keyed by name' => [['a' => ['x' => 'int_to_string']], NormalizerCode::InvalidRuleDefinition, 'the rules of a field are a list.'];
        yield 'a number for a rule' => [['a' => [5]], NormalizerCode::InvalidRuleDefinition, 'a rule is an alias, a NormalizationRule, or [alias or rule, parameters].'];
        yield 'three items' => [['a' => [['int_to_string', [], 'x']]], NormalizerCode::InvalidRuleDefinition, 'a rule is an alias, a NormalizationRule, or [alias or rule, parameters].'];
        yield 'a definition keyed by name' => [['a' => [['rule' => 'int_to_string']]], NormalizerCode::InvalidRuleDefinition, 'a rule is an alias, a NormalizationRule, or [alias or rule, parameters].'];
        yield 'an empty definition' => [['a' => [[]]], NormalizerCode::InvalidRuleDefinition, 'the first item names the rule, by alias or as a NormalizationRule.'];
        yield 'a number naming the rule' => [['a' => [[5, []]]], NormalizerCode::InvalidRuleDefinition, 'the first item names the rule, by alias or as a NormalizationRule.'];
        yield 'parameters not an array' => [['a' => [['int_to_string', 'x']]], NormalizerCode::InvalidRuleDefinition, 'the parameters of a rule are a map of names to values.'];
        yield 'parameters as a list' => [['a' => [['int_to_string', [1, 2]]]], NormalizerCode::InvalidRuleDefinition, 'the parameters of a rule are a map of names to values.'];
        yield 'parameters partly listed' => [['a' => [['int_to_string', ['x' => 1, 0 => 2]]]], NormalizerCode::InvalidRuleDefinition, 'the parameters of a rule are a map of names to values.'];
        yield 'parameters as a list of words' => [['a' => [['datetime', ['Y-m-d']]]], NormalizerCode::InvalidRuleDefinition, 'the parameters of a rule are a map of names to values.'];
        yield 'an unknown alias' => [['a' => ['nope']], NormalizerCode::UnknownRuleAlias, 'No rule is registered under the alias "nope".'];
        yield 'an unknown alias with parameters' => [['a' => [['nope', []]]], NormalizerCode::UnknownRuleAlias, 'No rule is registered under the alias "nope".'];
    }

    /**
     * Every definition is checked before the first event and the first
     * rule, so a mistake surfaces on the first call whatever the data.
     *
     * @param array<array-key, mixed> $fieldRules
     * @param non-empty-string        $ending
     */
    #[Test]
    #[DataProvider('invalidMaps')]
    #[Group('fail-closed')]
    public function ruleMapsAreCheckedBeforeAnythingRuns(array $fieldRules, NormalizerCode $code, string $ending): void
    {
        $events = 0;
        $engine = new NormalizerEngine(observer: static function () use (&$events): void {
            ++$events;
        });

        foreach ([Operation::Normalize, Operation::Denormalize] as $operation) {
            try {
                $operation === Operation::Normalize ? $engine->normalize([], ['b' => ['int_to_string'], ...$fieldRules]) : $engine->denormalize([], $fieldRules);
                self::fail('The map was accepted.');
            } catch (InvalidRuleException $exception) {
                self::assertSame($code, $exception->errorCode);
                self::assertStringEndsWith($ending, $exception->getMessage());
            }
        }

        self::assertSame(0, $events);
    }

    #[Test]
    #[Group('fail-closed')]
    public function theFieldIsNamedInADefinitionError(): void
    {
        $this->expectExceptionMessage('[NRM_3603] Invalid rule definition for field "user.age": the rules of a field are a list.');

        (new NormalizerEngine())->normalize([], ['user.age' => 'int_to_string']);
    }

    #[Test]
    public function integerFieldNamesAreFieldsToo(): void
    {
        $result = (new NormalizerEngine())->normalize([0 => 5, 1 => 6], [0 => ['int_to_string']]);

        self::assertSame([0 => '5', 1 => 6], $result->converted);
        self::assertSame(['0'], $result->changedFields());
    }

    #[Test]
    #[Group('fail-closed')]
    public function aRefusalNeverRepeatsTheValue(): void
    {
        try {
            (new NormalizerEngine())->normalize(['password' => 's3cr3t'], ['password' => ['prefix_keys']]);
            self::fail('The misconfiguration was accepted.');
        } catch (InvalidRuleException $exception) {
            self::assertStringContainsString('password', $exception->getMessage());
            self::assertStringNotContainsString('s3cr3t', $exception->getMessage());
        }
    }
}
