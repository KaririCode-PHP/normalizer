<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Rule\Object;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

/**
 * Normalizes DateTimeInterface → string, denormalizes string → DateTimeImmutable.
 *
 * Parameters: format (string, default 'Y-m-d\TH:i:sP' — ISO 8601).
 * @package  KaririCode\Normalizer\Rule\Object
 * @author   Walmir Silva <walmir.silva@kariricode.org>
 * @since    3.1.0 ARFA 1.3
 */
final readonly class DateTimeRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        if (! $value instanceof \DateTimeInterface) {
            return $value;
        }
        /** @var string $format */
        $format = $context->getParameter('format', \DateTimeInterface::ATOM);

        return $value->format($format);
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        if (! \is_string($value) || trim($value) === '') {
            return $value;
        }
        /** @var string $format */
        $format = $context->getParameter('format', \DateTimeInterface::ATOM);
        $dt = \DateTimeImmutable::createFromFormat($format, $value);

        return $dt !== false ? $dt : $value;
    }

    #[\Override]
    public function supportsNormalization(mixed $value, NormalizationContext $context): bool
    {
        return $value instanceof \DateTimeInterface;
    }

    #[\Override]
    public function supportsDenormalization(mixed $data, string $type, NormalizationContext $context): bool
    {
        return is_a($type, \DateTimeInterface::class, true);
    }

    #[\Override]
    public function getName(): string
    {
        return 'object.datetime';
    }
}
