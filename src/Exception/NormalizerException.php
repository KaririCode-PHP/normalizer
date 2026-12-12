<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

// ── Exception: NormalizerException ───────────────────────────────────
// Marks every exception kariricode/normalizer throws.
// ─────────────────────────────────────────────────────────────────────

/**
 * Lets a caller catch whatever this package throws with one type, while
 * each concrete exception also belongs to one kariricode/contract family
 * (Configuration or Validation) through its kariricode/exception base.
 *
 * Preconditions: none.
 *
 * Thread-safety: implementations are exceptions, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     try {
 *         $engine->normalize($data, $rules);
 *     } catch (NormalizerException $e) {
 *         $code = $e->errorCode; // a NormalizerCode case
 *     }
 *
 * References: ADR-004.
 *
 * @api
 */
interface NormalizerException extends Throwable
{
    public ErrorCode $errorCode { get; }
}
