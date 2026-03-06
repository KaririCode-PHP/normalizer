<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Exception;

/**
 * @package  KaririCode\Normalizer\Exception
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final class InvalidRuleException extends \InvalidArgumentException
{
    public static function duplicateAlias(string $alias): self
    {
        return new self("Normalization rule alias '{$alias}' is already registered.");
    }

    public static function unknownAlias(string $alias): self
    {
        return new self("Normalization rule alias '{$alias}' is not registered.");
    }
}
