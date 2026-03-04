<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use KaririCode\Normalizer\Configuration\NormalizerConfiguration;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Contract\RuleRegistry;
use KaririCode\Normalizer\Result\FieldNormalization;
use KaririCode\Normalizer\Result\NormalizationResult;

/**
 * Central normalization orchestrator.
 *
 * Normalizes per-field via rule pipelines. Supports both normalize
 * (object→array) and denormalize (array→object) directions.
 *
 * @package KaririCode\Normalizer\Core
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @since   3.1.0 ARFA 1.3
 */
final class NormalizerEngine
{
    public function __construct(
        private readonly RuleRegistry $registry,
        private readonly ?NormalizerConfiguration $configuration = null,
    ) {}

    /**
     * Normalize: apply per-field rule pipelines (object→array direction).
     *
     * @param array<string, mixed> $data
     * @param array<string, list<string|NormalizationRule|array{0: string|NormalizationRule, 1: array<string, mixed>}>> $fieldRules
     */
    public function normalize(array $data, array $fieldRules, ?string $format = null): NormalizationResult
    {
        $result = new NormalizationResult($data, $data);
        $baseContext = NormalizationContextImpl::create($format);

        foreach ($fieldRules as $field => $rules) {
            $value = $this->resolveValue($data, $field);
            $fieldContext = $baseContext->withField($field);

            foreach ($rules as $ruleDefinition) {
                [$rule, $params] = $this->resolveRule($ruleDefinition);
                $ctx = $params !== [] ? $fieldContext->withParameters($params) : $fieldContext;

                $before = $value;
                $value = $rule->normalize($value, $ctx);

                if ($before !== $value) {
                    $result->addNormalization(new FieldNormalization($field, $rule->getName(), $before, $value));
                }
            }

            $result->setNormalizedValue($field, $value);
        }

        return $result;
    }

    /**
     * Denormalize: apply per-field rule pipelines in reverse (array→object direction).
     *
     * @param array<string, mixed> $data
     * @param array<string, list<string|array>> $fieldRules
     */
    public function denormalize(array $data, array $fieldRules, ?string $format = null): NormalizationResult
    {
        $result = new NormalizationResult($data, $data);
        $baseContext = NormalizationContextImpl::create($format);

        foreach ($fieldRules as $field => $rules) {
            $value = $this->resolveValue($data, $field);
            $fieldContext = $baseContext->withField($field);

            foreach ($rules as $ruleDefinition) {
                [$rule, $params] = $this->resolveRule($ruleDefinition);
                $ctx = $params !== [] ? $fieldContext->withParameters($params) : $fieldContext;

                $before = $value;
                $value = $rule->denormalize($value, $ctx);

                if ($before !== $value) {
                    $result->addNormalization(new FieldNormalization($field, $rule->getName(), $before, $value));
                }
            }

            $result->setNormalizedValue($field, $value);
        }

        return $result;
    }

    private function resolveValue(array $data, string $field): mixed
    {
        if (array_key_exists($field, $data)) {
            return $data[$field];
        }
        $segments = explode('.', $field);
        $current = $data;
        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return null;
            }
            $current = $current[$segment];
        }
        return $current;
    }

    /** @return array{0: NormalizationRule, 1: array<string, mixed>} */
    private function resolveRule(string|array|NormalizationRule $definition): array
    {
        if ($definition instanceof NormalizationRule) {
            return [$definition, []];
        }
        if (is_string($definition)) {
            return [$this->registry->resolve($definition), []];
        }
        $ruleRef = $definition[0];
        $params = $definition[1] ?? [];
        $rule = $ruleRef instanceof NormalizationRule ? $ruleRef : $this->registry->resolve($ruleRef);
        return [$rule, $params];
    }
}
