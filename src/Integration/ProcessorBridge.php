<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Integration;

use KaririCode\Normalizer\Core\NormalizerEngine;
use KaririCode\Normalizer\Result\NormalizationResult;

final readonly class ProcessorBridge
{
    public function __construct(private NormalizerEngine $engine, private array $fieldRules) {}

    /** @return array{data: array<string, mixed>, result: NormalizationResult} */
    public function process(array $data): array
    {
        $result = $this->engine->normalize($data, $this->fieldRules);
        return ['data' => $result->getNormalizedData(), 'result' => $result];
    }
}
