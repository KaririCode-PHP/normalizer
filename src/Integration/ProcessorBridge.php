<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Integration;

use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Core\NormalizerEngine;
use KaririCode\Normalizer\Result\NormalizationResult;

/**
 * @package  KaririCode\Normalizer\Integration
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.2.0 ARFA 1.3
 */
final readonly class ProcessorBridge
{
    /**
     * @param array<string, list<string|NormalizationRule|array{0: string|NormalizationRule, 1: array<string, mixed>}>> $fieldRules
     */
    public function __construct(private NormalizerEngine $engine, private array $fieldRules)
    {
    }

    /**
     * @param array<string, mixed> $data
     * @return array{data: array<string, mixed>, result: NormalizationResult}
     */
    public function process(array $data): array
    {
        $result = $this->engine->normalize($data, $this->fieldRules);

        return ['data' => $result->getNormalizedData(), 'result' => $result];
    }
}
