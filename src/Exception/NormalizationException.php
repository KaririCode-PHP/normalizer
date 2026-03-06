<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Exception;

/**
 * @package  KaririCode\Normalizer\Exception
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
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
