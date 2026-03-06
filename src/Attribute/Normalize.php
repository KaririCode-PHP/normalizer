<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Attribute;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::IS_REPEATABLE)]
/**
 * @package  KaririCode\Normalizer\Attribute
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.2.0 ARFA 1.3
 */
final readonly class Normalize
{
    /** @var list<array{0: string, 1: array<string, mixed>}|string> */
    public array $rules;

    /**
     * @param array{0: string, 1: array<string, mixed>}|string ...$rules
     */
    public function __construct(string|array ...$rules)
    {
        /** @var list<array{0: string, 1: array<string, mixed>}|string> $normalised */
        $normalised = array_values($rules);
        $this->rules = $normalised;
    }
}
