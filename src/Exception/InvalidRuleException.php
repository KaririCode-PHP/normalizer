<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Exception\ErrorCode;

// ── Exception: InvalidRuleException ──────────────────────────────────
// A rule is defined, registered or configured wrongly (codes 3601–3606).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a mistake in how rules are written down: an alias registered
 * twice or never registered, a rule definition that is neither an alias,
 * a NormalizationRule nor [rule, parameters], a parameter a rule needs and
 * did not get or got with the wrong type, named arguments on
 * #[Normalize]. Normalization never fails because of the input, so every
 * exception here is the application's mistake.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Normalizer\Core\InMemoryRuleRegistry;
 * use KaririCode\Normalizer\Exception\InvalidRuleException;
 *
 * try {
 *     InMemoryRuleRegistry::withDefaults()->resolve('snake_cse');
 * } catch (InvalidRuleException $e) {
 *     $alias = $e->alias;
 * }
 *
 * assert(isset($alias));
 * assert($alias === 'snake_cse');
 * ```
 *
 * References: ADR-004; SPEC-001 §5.
 *
 * @api
 */
final class InvalidRuleException extends ConfigurationBase implements NormalizerException
{
    /** The alias of a rule that is registered twice or not at all. */
    public private(set) ?string $alias = null;

    /** The field whose rule is wrong. */
    public private(set) ?string $field = null;

    /** The rule parameter that is missing or wrong. */
    public private(set) ?string $parameter = null;

    /** The smallest value the parameter takes. */
    public private(set) ?int $minimum = null;

    /** The debug type of the value the parameter was given. */
    public private(set) ?string $givenType = null;

    /** The attribute that was given named arguments. */
    public private(set) ?string $attribute = null;

    /** @var list<string> The named arguments the attribute does not take. */
    public private(set) array $names = [];

    /**
     * @deprecated 4.1.0 Private in 5.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-009).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function duplicateAlias(string $alias): self
    {
        $duplicate = new self(NormalizerCode::DuplicateRuleAlias, 'A rule is already registered under the alias ' . self::quote($alias) . '.');
        $duplicate->alias = $alias;

        return $duplicate;
    }

    public static function unknownAlias(string $alias): self
    {
        $unknown = new self(NormalizerCode::UnknownRuleAlias, 'No rule is registered under the alias ' . self::quote($alias) . '.');
        $unknown->alias = $alias;

        return $unknown;
    }

    public static function emptyAlias(): self
    {
        return new self(NormalizerCode::InvalidRuleDefinition, 'A rule alias must not be empty.');
    }

    public static function rulesNotAList(string $field): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the rules of a field are a list.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function overlappingFields(string $field, string $parent): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the map also names its parent ' . self::quote($parent) . '.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleMalformed(string $field): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': a rule is an alias, a NormalizationRule, or [alias or rule, parameters].');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleNameMissing(string $field): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the first item names the rule, by alias or as a NormalizationRule.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleParametersNotAMap(string $field): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the parameters of a rule are a map of names to values.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function missingParameter(string $field, string $parameter): self
    {
        $missing = new self(NormalizerCode::MissingRuleParameter, 'A rule on field ' . self::quote($field) . ' needs the parameter ' . self::quote($parameter) . '.');
        $missing->field = $field;
        $missing->parameter = $parameter;

        return $missing;
    }

    public static function parameterNotAnInteger(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an integer, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotAString(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a string, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotABoolean(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a boolean, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotAnArray(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an array, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function keysListHoldsAnInvalidKey(string $field, string $givenType): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter "keys" of a rule on field ' . self::quote($field) . " must be a list of strings and integers, a list holding {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = 'keys';
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function defaultNotAScalar(string $field, string $givenType): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter "default" of a rule on field ' . self::quote($field) . " must be a string, an integer, a float or a boolean, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = 'default';
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function timezoneInvalid(string $field): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter "timezone" of a rule on field ' . self::quote($field) . ' must be a time zone identifier.');
        $invalid->field = $field;
        $invalid->parameter = 'timezone';

        return $invalid;
    }

    public static function dateFormatEmpty(string $field): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter "format" of a rule on field ' . self::quote($field) . ' must be a non-empty date format.');
        $invalid->field = $field;
        $invalid->parameter = 'format';

        return $invalid;
    }

    public static function dateClassInvalid(string $field): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter "class" of a rule on field ' . self::quote($field) . ' must be DateTimeImmutable, DateTime or a subclass of either.');
        $invalid->field = $field;
        $invalid->parameter = 'class';

        return $invalid;
    }

    public static function uuidClassInvalid(string $field): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter "class" of a rule on field ' . self::quote($field) . ' must be a class with a public static fromString().');
        $invalid->field = $field;
        $invalid->parameter = 'class';

        return $invalid;
    }

    public static function prefixEmpty(string $field): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter "prefix" of a rule on field ' . self::quote($field) . ' must be a non-empty string.');
        $invalid->field = $field;
        $invalid->parameter = 'prefix';

        return $invalid;
    }

    public static function keysNotAList(string $field): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter "keys" of a rule on field ' . self::quote($field) . ' must be a list of strings and integers, a map given.');
        $invalid->field = $field;
        $invalid->parameter = 'keys';

        return $invalid;
    }

    public static function falseValueSameAsTrue(string $field): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter "false_value" of a rule on field ' . self::quote($field) . ' must be a word other than true_value, ignoring case.');
        $invalid->field = $field;
        $invalid->parameter = 'false_value';

        return $invalid;
    }

    public static function classNotInstantiable(string $field): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter "class" of a rule on field ' . self::quote($field) . ' must be the name of an instantiable class.');
        $invalid->field = $field;
        $invalid->parameter = 'class';

        return $invalid;
    }

    public static function enumClassInvalid(string $field): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter "enum_class" of a rule on field ' . self::quote($field) . ' must be the name of an enum.');
        $invalid->field = $field;
        $invalid->parameter = 'enum_class';

        return $invalid;
    }

    public static function parameterBelowMinimum(string $field, string $parameter, int $minimum): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an integer of {$minimum} or more.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->minimum = $minimum;

        return $invalid;
    }

    /**
     * @param list<string> $names
     */
    public static function namedArguments(string $attribute, array $names): self
    {
        $invalid = new self(NormalizerCode::NamedAttributeArguments, "#[{$attribute}] takes no named arguments (" . implode(', ', $names) . "); pass parameters as ['alias', ['parameter' => value]].");
        $invalid->attribute = $attribute;
        $invalid->names = $names;

        return $invalid;
    }

    /**
     * @deprecated 4.1.0 Removed in 5.0.0: use the named constructor of the rule, such as rulesNotAList() (Specification 4.8.1 §8.4; ADR-009).
     */
    public static function invalidDefinition(string $field, string $reason): self
    {
        $invalid = new self(NormalizerCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ": {$reason}.");
        $invalid->field = $field;

        return $invalid;
    }

    /**
     * @deprecated 4.1.0 Removed in 5.0.0: use the named constructor of the rule, such as parameterNotAnInteger(), which does not repeat the rejected value (E-047) (Specification 4.8.1 §8.4; ADR-009).
     */
    public static function invalidParameter(string $field, string $parameter, string $expected, string $given = ''): self
    {
        $given = $given === '' ? '' : ", {$given} given";

        $invalid = new self(NormalizerCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be {$expected}{$given}.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;

        return $invalid;
    }
}
