<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Exception;

use KaririCode\Exception\ErrorCode;
use KaririCode\Exception\ValidationException as ValidationBase;

// ── Exception: UnsupportedInputException ─────────────────────────────
// A processor received something other than an array (code 3640).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports input a processor cannot convert: the rules of
 * NormalizationProcessor and DenormalizationProcessor name fields, so the
 * input must be an array of them. The message names the type received,
 * never the value.
 *
 * Preconditions: built only through the named constructor.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Normalizer\Core\NormalizerEngine;
 * use KaririCode\Normalizer\Exception\UnsupportedInputException;
 * use KaririCode\Normalizer\Integration\NormalizationProcessor;
 *
 * $step = new NormalizationProcessor(new NormalizerEngine(), ['quantity' => ['int_to_string']]);
 *
 * try {
 *     $step->process('{"quantity": 3}');   // decode it in an earlier step
 * } catch (UnsupportedInputException $e) {
 *     $type = $e->givenType;
 * }
 *
 * assert(isset($type));
 * assert($type === 'string');
 * ```
 *
 * References: ADR-004; kariricode/contract Processor.
 *
 * @api
 */
final class UnsupportedInputException extends ValidationBase implements NormalizerException
{
    /** The debug type of the input the processors cannot take. */
    public private(set) string $givenType = '';

    /**
     * @deprecated 4.1.0 Private in 5.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-009).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function notAnArray(string $type): self
    {
        $unsupported = new self(NormalizerCode::UnsupportedInput, "The normalizer's processors expect an array of fields, {$type} given.");
        $unsupported->givenType = $type;

        return $unsupported;
    }
}
