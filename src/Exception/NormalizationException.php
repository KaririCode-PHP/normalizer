<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Exception;

final class NormalizationException extends \RuntimeException
{
    public static function maxDepthExceeded(int $depth): self
    {
        return new self("Maximum normalization depth of {$depth} exceeded.");
    }

    public static function unsupportedType(string $type): self
    {
        return new self("Cannot normalize/denormalize type '{$type}'.");
    }
}
