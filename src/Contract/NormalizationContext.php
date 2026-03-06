<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Contract;

/**
 * Immutable context for normalization operations.
 *
 * @package KaririCode\Normalizer\Contract
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @since   3.1.0 ARFA 1.3
 */
interface NormalizationContext
{
    public function getFieldName(): string;

    public function getFormat(): ?string;

    public function getParameter(string $key, mixed $default = null): mixed;

    /** @return array<string, mixed> */
    public function getParameters(): array;

    public function getTargetType(): ?string;

    public function getDepth(): int;

    public function withField(string $field): static;

    /** @param array<string, mixed> $parameters */
    public function withParameters(array $parameters): static;

    public function withTargetType(string $type): static;

    public function withDepth(int $depth): static;
}
