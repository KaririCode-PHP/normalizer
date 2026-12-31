<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use Closure;
use KaririCode\Normalizer\Configuration\NormalizerConfiguration;
use KaririCode\Normalizer\Contract\RuleRegistry;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Event\NormalizationCompletedEvent;
use KaririCode\Normalizer\Event\NormalizationStartedEvent;
use KaririCode\Normalizer\Event\Operation;
use KaririCode\Normalizer\Exception\InvalidRuleException;
use KaririCode\Normalizer\Core\Result\FieldChange;
use KaririCode\Normalizer\Core\Result\NormalizationResult;

// ── Core: NormalizerEngine ───────────────────────────────────────────
// Converts fields into their plain form and back, with a record of changes.
// ─────────────────────────────────────────────────────────────────────

/**
 * Normalizes an array of fields against a rule map: for each field present
 * in the input, it reads the value by its dotted path, passes it through
 * the field's rules in order (each rule receives the previous one's
 * output) and writes the result back at the same path of a copy.
 * denormalize() runs the same map backwards — each rule's inverse, last
 * rule first — so one map serves both directions. A rule without an
 * inverse (sorting, dropping entries) leaves the value as it is on the
 * way back.
 * Fields the input does not have are left out, so neither direction adds
 * keys. With tracking on, every change a rule made is recorded. The
 * observer receives a NormalizationStartedEvent and a
 * NormalizationCompletedEvent per call.
 *
 * Preconditions: a rule definition is an alias, a NormalizationRule, or a
 * list [alias or rule, parameters]; anything else is an
 * InvalidRuleException, as is an unknown alias or a missing parameter,
 * and every definition is checked before the data is read.
 *
 * Thread-safety: immutable; the registry is read, never written.
 *
 * Side effects: the observer is called twice per call.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Normalizer\Core\NormalizerEngine;
 *
 * enum OrderStatus: string
 * {
 *     case Paid = 'paid';
 * }
 *
 * $engine = new NormalizerEngine();
 * $map = ['status' => [['enum', ['enum_class' => OrderStatus::class]]]];
 *
 * $plain = $engine->normalize(['status' => OrderStatus::Paid], $map)->converted;
 *
 * assert($plain === ['status' => 'paid']);
 * assert($engine->denormalize($plain, $map)->get('status') === OrderStatus::Paid);
 * ```
 *
 * References: ADR-001; ADR-002; ADR-006; SPEC-001.
 *
 * @api
 */
final readonly class NormalizerEngine
{
    public RuleRegistry $registry;

    public NormalizerConfiguration $configuration;

    private ?Closure $observer;

    public function __construct(
        ?RuleRegistry $registry = null,
        ?NormalizerConfiguration $configuration = null,
        ?Closure $observer = null,
    ) {
        $this->registry = $registry ?? InMemoryRuleRegistry::withDefaults();
        $this->configuration = $configuration ?? new NormalizerConfiguration();
        $this->observer = $observer;
    }

    /**
     * Converts the fields into their plain form, each through its rules
     * in order.
     *
     * @param array<array-key, mixed> $data       the fields to normalize
     * @param array<array-key, mixed> $fieldRules field path => list of rule definitions
     */
    public function normalize(array $data, array $fieldRules): NormalizationResult
    {
        return $this->run(data: $data, fieldRules: $fieldRules, operation: Operation::Normalize);
    }

    /**
     * Converts the fields back from their plain form, each through its
     * rules in reverse order, so the same map undoes normalize().
     *
     * @param array<array-key, mixed> $data       the fields to denormalize
     * @param array<array-key, mixed> $fieldRules field path => list of rule definitions
     */
    public function denormalize(array $data, array $fieldRules): NormalizationResult
    {
        return $this->run(data: $data, fieldRules: $fieldRules, operation: Operation::Denormalize);
    }

    /**
     * @param array<array-key, mixed> $data
     * @param array<array-key, mixed> $fieldRules
     */
    private function run(array $data, array $fieldRules, Operation $operation): NormalizationResult
    {
        $plan = [];

        /** @var mixed $rules Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($fieldRules as $field => $rules) {
            $this->checkPath(field: (string) $field, fieldRules: $fieldRules, data: $data);
            $definitions = $this->definitions((string) $field, $rules);
            $plan[] = [(string) $field, $operation === Operation::Denormalize ? array_reverse($definitions) : $definitions];
        }

        $startedAt = hrtime(true);
        $this->emit(new NormalizationStartedEvent(fields: array_column($plan, 0), operation: $operation, timestamp: microtime(true)));
        $context = new RuleContext(data: $data);
        $converted = $data;
        $changes = [];

        foreach ($plan as [$field, $definitions]) {
            if (!DataPath::exists($data, $field)) {
                continue;
            }

            $changed = $this->convertField(context: $context->withField($field), definitions: $definitions, operation: $operation);
            $converted = DataPath::with(data: $converted, path: $field, value: $changed[0]);
            array_push($changes, ...$changed[1]);
        }

        $result = new NormalizationResult(original: $data, converted: $converted, changes: $changes);
        $this->emit(new NormalizationCompletedEvent(result: $result, operation: $operation, durationMs: (hrtime(true) - $startedAt) / 1_000_000));

        return $result;
    }

    /**
     * A literal top-level key containing dots takes precedence over
     * traversal in DataPath, so it writes a separate value.
     *
     * @param array<array-key, mixed> $fieldRules
     * @param array<array-key, mixed> $data
     */
    private function checkPath(string $field, array $fieldRules, array $data): void
    {
        if (array_key_exists($field, $data)) {
            return;
        }

        $parent = $field;

        while (($dot = strrpos($parent, '.')) !== false) {
            $parent = substr(string: $parent, offset: 0, length: $dot);

            if (array_key_exists($parent, $fieldRules) && (!str_contains($parent, '.') || !array_key_exists($parent, $data))) {
                throw InvalidRuleException::overlappingFields($field, $parent);
            }
        }
    }

    /**
     * @param list<array{NormalizationRule, array<string, mixed>}> $definitions
     *
     * @return array{mixed, list<FieldChange>}
     */
    private function convertField(RuleContext $context, array $definitions, Operation $operation): array
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = DataPath::value($context->data, $context->field);
        $changes = [];

        foreach ($definitions as [$rule, $parameters]) {
            /** @var mixed $before Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
            $before = $value;
            $ruleContext = $context->withParameters($parameters);
            /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
            $value = $operation === Operation::Normalize ? $rule->normalize($value, $ruleContext) : $rule->denormalize($value, $ruleContext);

            if ($this->configuration->trackChanges && $before !== $value) {
                $changes[] = new FieldChange(field: $context->field, ruleName: $rule->name(), before: $before, after: $value);
            }
        }

        return [$value, $changes];
    }

    /**
     * @return list<array{NormalizationRule, array<string, mixed>}>
     */
    private function definitions(string $field, mixed $rules): array
    {
        if (!is_array($rules) || !array_is_list($rules)) {
            throw InvalidRuleException::rulesNotAList($field);
        }

        return array_map(fn(mixed $definition): array => $this->definition($field, $definition), $rules);
    }

    /**
     * @return array{NormalizationRule, array<string, mixed>}
     */
    private function definition(string $field, mixed $definition): array
    {
        if ($definition instanceof NormalizationRule) {
            return [$definition, []];
        }

        if (is_string($definition)) {
            return [$this->registry->resolve($definition), []];
        }

        if (!is_array($definition) || !array_is_list($definition) || count($definition) > 2) {
            throw InvalidRuleException::ruleMalformed($field);
        }

        return [$this->rule($field, $definition[0] ?? null), $this->parameters($field, $definition[1] ?? [])];
    }

    private function rule(string $field, mixed $rule): NormalizationRule
    {
        if (is_string($rule)) {
            return $this->registry->resolve($rule);
        }

        return $rule instanceof NormalizationRule ? $rule : throw InvalidRuleException::ruleNameMissing($field);
    }

    /**
     * @return array<string, mixed>
     */
    private function parameters(string $field, mixed $parameters): array
    {
        if (!is_array($parameters) || array_filter(array_keys($parameters), is_int(...)) !== []) {
            throw InvalidRuleException::ruleParametersNotAMap($field);
        }

        /** @var array<string, mixed> $parameters the analysers do not narrow the keys of an array from a filter of its keys (E-077) */
        return $parameters;
    }

    private function emit(NormalizationStartedEvent|NormalizationCompletedEvent $event): void
    {
        if ($this->observer !== null) {
            ($this->observer)($event);
        }
    }
}
