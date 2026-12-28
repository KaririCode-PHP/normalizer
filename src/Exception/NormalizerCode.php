<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Exception;

use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;

// ── Exception: NormalizerCode ────────────────────────────────────────
// Every code this package throws, inside block NRM 3600–3699.
// ─────────────────────────────────────────────────────────────────────

/**
 * Names each failure the package can throw, inside the block
 * kariricode/exception's CODE-BLOCKS.md records for kariricode/normalizer:
 * 3600–3619 rule definitions and the registry, 3620–3629 container
 * bindings, 3630–3639 the attributes, 3640–3649 the integrations.
 *
 * ARFA 1.3 E-003: backed because getCode() reads the integer through
 * kariricode/exception's ErrorCode; every other enum of the package is
 * pure.
 *
 * Preconditions: none; the cases are constants.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Normalizer\Exception\NormalizerCode;
 *
 * $code = NormalizerCode::UnknownRuleAlias;
 *
 * assert($code->value === 3602);
 * assert(NormalizerCode::prefix() === 'NRM');
 * ```
 *
 * References: ADR-004; kariricode/exception CODE-BLOCKS.md.
 *
 * @api
 */
enum NormalizerCode: int implements ErrorCode
{
    case DuplicateRuleAlias = 3601;
    case UnknownRuleAlias = 3602;
    case InvalidRuleDefinition = 3603;
    case MissingRuleParameter = 3604;
    case InvalidRuleParameter = 3605;
    case NamedAttributeArguments = 3606;
    case InvalidBinding = 3620;
    case PropertyMismatch = 3630;
    case InvalidAttribute = 3631;
    case UnsupportedInput = 3640;

    #[\Override]
    public static function prefix(): string
    {
        return 'NRM';
    }

    #[\Override]
    public static function block(): CodeBlock
    {
        return new CodeBlock(3600, 3699);
    }
}
