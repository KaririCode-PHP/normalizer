<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Exception;

use Closure;
use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Validation;
use KaririCode\Normalizer\Exception\ConfigurationException;
use KaririCode\Normalizer\Exception\InvalidAttributeException;
use KaririCode\Normalizer\Exception\InvalidRuleException;
use KaririCode\Normalizer\Exception\NormalizerCode;
use KaririCode\Normalizer\Exception\NormalizerException;
use KaririCode\Normalizer\Exception\PropertyMismatchException;
use KaririCode\Normalizer\Exception\UnsupportedInputException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

// ── Unit: ExceptionsTest ─────────────────────────────────────────────
// Codes, families and messages of every exception.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(NormalizerCode::class)]
#[CoversClass(InvalidRuleException::class)]
#[CoversClass(ConfigurationException::class)]
#[CoversClass(InvalidAttributeException::class)]
#[CoversClass(PropertyMismatchException::class)]
#[CoversClass(UnsupportedInputException::class)]
final class ExceptionsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable, NormalizerCode, class-string, string}>
     */
    public static function exceptions(): iterable
    {
        yield 'duplicate alias' => [static fn(): Throwable => InvalidRuleException::duplicateAlias('enum'), NormalizerCode::DuplicateRuleAlias, Configuration::class, 'A rule is already registered under the alias "enum".'];
        yield 'unknown alias' => [static fn(): Throwable => InvalidRuleException::unknownAlias("da\nte"), NormalizerCode::UnknownRuleAlias, Configuration::class, 'No rule is registered under the alias "da\\nte".'];
        yield 'invalid definition' => [static fn(): Throwable => InvalidRuleException::invalidDefinition(field: 'a.b', reason: 'the rules of a field are a list'), NormalizerCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "a.b": the rules of a field are a list.'];
        yield 'empty alias' => [static fn(): Throwable => InvalidRuleException::emptyAlias(), NormalizerCode::InvalidRuleDefinition, Configuration::class, 'A rule alias must not be empty.'];
        yield 'missing parameter' => [static fn(): Throwable => InvalidRuleException::missingParameter(field: 'plan', parameter: 'enum_class'), NormalizerCode::MissingRuleParameter, Configuration::class, 'A rule on field "plan" needs the parameter "enum_class".'];
        yield 'invalid parameter' => [static fn(): Throwable => InvalidRuleException::invalidParameter(field: 'price', parameter: 'precision', expected: 'an integer of 0 or more', given: '-1'), NormalizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "precision" of a rule on field "price" must be an integer of 0 or more, -1 given.'];
        yield 'invalid parameter, nothing given' => [static fn(): Throwable => InvalidRuleException::invalidParameter(field: 'id', parameter: 'prefix', expected: 'a non-empty string'), NormalizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "prefix" of a rule on field "id" must be a non-empty string.'];
        yield 'named arguments' => [static fn(): Throwable => InvalidRuleException::namedArguments(attribute: 'Normalize', names: ['format']), NormalizerCode::NamedAttributeArguments, Configuration::class, "#[Normalize] takes no named arguments (format); pass parameters as ['alias', ['parameter' => value]]."];
        yield 'invalid binding' => [static fn(): Throwable => ConfigurationException::invalidBinding(id: 'App\\Service', type: 'array'), NormalizerCode::InvalidBinding, Configuration::class, 'The container resolves "App\\\\Service" to array, which is not an instance of it.'];
        yield 'property mismatch' => [static fn(): Throwable => PropertyMismatchException::doesNotFit(property: 'App\\Dto::$age', type: 'string'), NormalizerCode::PropertyMismatch, Validation::class, 'The denormalized value of "App\\\\Dto::$age" does not fit it (string given).'];
        yield 'undeclared' => [static fn(): Throwable => InvalidAttributeException::undeclared('App\\Dto'), NormalizerCode::InvalidAttribute, Configuration::class, '"App\\\\Dto" declares no #[Normalize] property, so there is nothing to normalize or fill.'];
        yield 'not an array' => [static fn(): Throwable => UnsupportedInputException::notAnArray('string'), NormalizerCode::UnsupportedInput, Validation::class, "The normalizer's processors expect an array of fields, string given."];
        yield 'a long name is cut' => [static fn(): Throwable => InvalidRuleException::unknownAlias(str_repeat('a', 200)), NormalizerCode::UnknownRuleAlias, Configuration::class, 'No rule is registered under the alias "' . str_repeat('a', 128) . '…".'];
        yield 'rulesNotAList' => [static fn(): Throwable => InvalidRuleException::rulesNotAList('a.b'), NormalizerCode::from(3603), Configuration::class, 'Invalid rule definition for field "a.b": the rules of a field are a list.'];
        yield 'ruleMalformed' => [static fn(): Throwable => InvalidRuleException::ruleMalformed('a.b'), NormalizerCode::from(3603), Configuration::class, 'Invalid rule definition for field "a.b": a rule is an alias, a NormalizationRule, or [alias or rule, parameters].'];
        yield 'ruleNameMissing' => [static fn(): Throwable => InvalidRuleException::ruleNameMissing('a.b'), NormalizerCode::from(3603), Configuration::class, 'Invalid rule definition for field "a.b": the first item names the rule, by alias or as a NormalizationRule.'];
        yield 'ruleParametersNotAMap' => [static fn(): Throwable => InvalidRuleException::ruleParametersNotAMap('a.b'), NormalizerCode::from(3603), Configuration::class, 'Invalid rule definition for field "a.b": the parameters of a rule are a map of names to values.'];
        yield 'parameterNotAnInteger' => [static fn(): Throwable => InvalidRuleException::parameterNotAnInteger('price', 'precision', 'string'), NormalizerCode::from(3605), Configuration::class, 'The parameter "precision" of a rule on field "price" must be an integer, string given.'];
        yield 'parameterNotAString' => [static fn(): Throwable => InvalidRuleException::parameterNotAString('name', 'prefix', 'int'), NormalizerCode::from(3605), Configuration::class, 'The parameter "prefix" of a rule on field "name" must be a string, int given.'];
        yield 'parameterNotABoolean' => [static fn(): Throwable => InvalidRuleException::parameterNotABoolean('active', 'strict', 'string'), NormalizerCode::from(3605), Configuration::class, 'The parameter "strict" of a rule on field "active" must be a boolean, string given.'];
        yield 'parameterNotAnArray' => [static fn(): Throwable => InvalidRuleException::parameterNotAnArray('data', 'keys', 'string'), NormalizerCode::from(3605), Configuration::class, 'The parameter "keys" of a rule on field "data" must be an array, string given.'];
        yield 'keysListHoldsAnInvalidKey' => [static fn(): Throwable => InvalidRuleException::keysListHoldsAnInvalidKey('data', 'float'), NormalizerCode::from(3605), Configuration::class, 'The parameter "keys" of a rule on field "data" must be a list of strings and integers, a list holding float given.'];
        yield 'defaultNotAScalar' => [static fn(): Throwable => InvalidRuleException::defaultNotAScalar('nickname', 'array'), NormalizerCode::from(3605), Configuration::class, 'The parameter "default" of a rule on field "nickname" must be a string, an integer, a float or a boolean, array given.'];
        yield 'timezoneInvalid' => [static fn(): Throwable => InvalidRuleException::timezoneInvalid('createdAt'), NormalizerCode::from(3605), Configuration::class, 'The parameter "timezone" of a rule on field "createdAt" must be a time zone identifier.'];
        yield 'dateFormatEmpty' => [static fn(): Throwable => InvalidRuleException::dateFormatEmpty('createdAt'), NormalizerCode::from(3605), Configuration::class, 'The parameter "format" of a rule on field "createdAt" must be a non-empty date format.'];
        yield 'dateClassInvalid' => [static fn(): Throwable => InvalidRuleException::dateClassInvalid('createdAt'), NormalizerCode::from(3605), Configuration::class, 'The parameter "class" of a rule on field "createdAt" must be DateTimeImmutable, DateTime or a subclass of either.'];
        yield 'uuidClassInvalid' => [static fn(): Throwable => InvalidRuleException::uuidClassInvalid('id'), NormalizerCode::from(3605), Configuration::class, 'The parameter "class" of a rule on field "id" must be a class with a public static fromString().'];
        yield 'prefixEmpty' => [static fn(): Throwable => InvalidRuleException::prefixEmpty('data'), NormalizerCode::from(3605), Configuration::class, 'The parameter "prefix" of a rule on field "data" must be a non-empty string.'];
        yield 'keysNotAList' => [static fn(): Throwable => InvalidRuleException::keysNotAList('data'), NormalizerCode::from(3605), Configuration::class, 'The parameter "keys" of a rule on field "data" must be a list of strings and integers, a map given.'];
        yield 'falseValueSameAsTrue' => [static fn(): Throwable => InvalidRuleException::falseValueSameAsTrue('active'), NormalizerCode::from(3605), Configuration::class, 'The parameter "false_value" of a rule on field "active" must be a word other than true_value, ignoring case.'];
        yield 'classNotInstantiable' => [static fn(): Throwable => InvalidRuleException::classNotInstantiable('address'), NormalizerCode::from(3605), Configuration::class, 'The parameter "class" of a rule on field "address" must be the name of an instantiable class.'];
        yield 'enumClassInvalid' => [static fn(): Throwable => InvalidRuleException::enumClassInvalid('status'), NormalizerCode::from(3605), Configuration::class, 'The parameter "enum_class" of a rule on field "status" must be the name of an enum.'];
        yield 'parameterBelowMinimum' => [static fn(): Throwable => InvalidRuleException::parameterBelowMinimum('price', 'precision', 0), NormalizerCode::from(3605), Configuration::class, 'The parameter "precision" of a rule on field "price" must be an integer of 0 or more.'];
    }

    /**
     * @param Closure(): Throwable $build
     * @param class-string         $family
     */
    #[Test]
    #[DataProvider('exceptions')]
    public function eachExceptionCarriesItsCodeFamilyAndMessage(Closure $build, NormalizerCode $code, string $family, string $message): void
    {
        $exception = $build();

        self::assertInstanceOf(NormalizerException::class, $exception);
        self::assertInstanceOf($family, $exception);
        self::assertSame($code, $exception->errorCode);
        self::assertSame($code->value, $exception->getCode());
        self::assertSame("[NRM_{$code->value}] {$message}", $exception->getMessage());
        self::assertNull($exception->getPrevious());
    }

    #[Test]
    public function causesAreKeptAsPrevious(): void
    {
        $cause = new LogicException('cause');

        self::assertSame($cause, PropertyMismatchException::doesNotFit(property: 'A::$a', type: 'int', previous: $cause)->getPrevious());
    }

    #[Test]
    public function theCodeTableNamesItsPrefixAndBlock(): void
    {
        self::assertSame('NRM', NormalizerCode::prefix());
        self::assertSame([3600, 3699], [NormalizerCode::block()->first, NormalizerCode::block()->last]);

        foreach (NormalizerCode::cases() as $code) {
            self::assertTrue(NormalizerCode::block()->contains($code->value), $code->name);
        }
    }

    /**
     * What a handler reads instead of the message (Specification 4.8.1 §8.4; ADR-009).
     *
     * @return iterable<string, array{Closure(): Throwable, array<string, mixed>}>
     */
    public static function failureData(): iterable
    {
        yield 'rulesNotAList' => [static fn(): Throwable => InvalidRuleException::rulesNotAList('a.b'), ['field' => 'a.b']];
        yield 'ruleMalformed' => [static fn(): Throwable => InvalidRuleException::ruleMalformed('a.b'), ['field' => 'a.b']];
        yield 'ruleNameMissing' => [static fn(): Throwable => InvalidRuleException::ruleNameMissing('a.b'), ['field' => 'a.b']];
        yield 'ruleParametersNotAMap' => [static fn(): Throwable => InvalidRuleException::ruleParametersNotAMap('a.b'), ['field' => 'a.b']];
        yield 'parameterNotAnInteger' => [static fn(): Throwable => InvalidRuleException::parameterNotAnInteger('price', 'precision', 'string'), ['field' => 'price', 'parameter' => 'precision', 'givenType' => 'string']];
        yield 'parameterNotAString' => [static fn(): Throwable => InvalidRuleException::parameterNotAString('name', 'prefix', 'int'), ['field' => 'name', 'parameter' => 'prefix', 'givenType' => 'int']];
        yield 'parameterNotABoolean' => [static fn(): Throwable => InvalidRuleException::parameterNotABoolean('active', 'strict', 'string'), ['field' => 'active', 'parameter' => 'strict', 'givenType' => 'string']];
        yield 'parameterNotAnArray' => [static fn(): Throwable => InvalidRuleException::parameterNotAnArray('data', 'keys', 'string'), ['field' => 'data', 'parameter' => 'keys', 'givenType' => 'string']];
        yield 'keysListHoldsAnInvalidKey' => [static fn(): Throwable => InvalidRuleException::keysListHoldsAnInvalidKey('data', 'float'), ['field' => 'data', 'parameter' => 'keys', 'givenType' => 'float']];
        yield 'defaultNotAScalar' => [static fn(): Throwable => InvalidRuleException::defaultNotAScalar('nickname', 'array'), ['field' => 'nickname', 'parameter' => 'default', 'givenType' => 'array']];
        yield 'timezoneInvalid' => [static fn(): Throwable => InvalidRuleException::timezoneInvalid('createdAt'), ['field' => 'createdAt', 'parameter' => 'timezone']];
        yield 'dateFormatEmpty' => [static fn(): Throwable => InvalidRuleException::dateFormatEmpty('createdAt'), ['field' => 'createdAt', 'parameter' => 'format']];
        yield 'dateClassInvalid' => [static fn(): Throwable => InvalidRuleException::dateClassInvalid('createdAt'), ['field' => 'createdAt', 'parameter' => 'class']];
        yield 'uuidClassInvalid' => [static fn(): Throwable => InvalidRuleException::uuidClassInvalid('id'), ['field' => 'id', 'parameter' => 'class']];
        yield 'prefixEmpty' => [static fn(): Throwable => InvalidRuleException::prefixEmpty('data'), ['field' => 'data', 'parameter' => 'prefix']];
        yield 'keysNotAList' => [static fn(): Throwable => InvalidRuleException::keysNotAList('data'), ['field' => 'data', 'parameter' => 'keys']];
        yield 'falseValueSameAsTrue' => [static fn(): Throwable => InvalidRuleException::falseValueSameAsTrue('active'), ['field' => 'active', 'parameter' => 'false_value']];
        yield 'classNotInstantiable' => [static fn(): Throwable => InvalidRuleException::classNotInstantiable('address'), ['field' => 'address', 'parameter' => 'class']];
        yield 'enumClassInvalid' => [static fn(): Throwable => InvalidRuleException::enumClassInvalid('status'), ['field' => 'status', 'parameter' => 'enum_class']];
        yield 'parameterBelowMinimum' => [static fn(): Throwable => InvalidRuleException::parameterBelowMinimum('price', 'precision', 0), ['field' => 'price', 'parameter' => 'precision', 'minimum' => 0]];
        yield 'namedArguments' => [static fn(): Throwable => InvalidRuleException::namedArguments(attribute: 'Normalize', names: ['precision']), ['attribute' => 'Normalize', 'names' => ['precision']]];
        yield 'invalidBinding' => [static fn(): Throwable => ConfigurationException::invalidBinding(id: 'App\\Service', type: 'array'), ['serviceId' => 'App\\Service', 'resolvedType' => 'array']];
        yield 'doesNotFit' => [static fn(): Throwable => PropertyMismatchException::doesNotFit(property: 'App\\Dto::$age', type: 'string'), ['property' => 'App\\Dto::$age', 'givenType' => 'string']];
        yield 'notAnArray' => [static fn(): Throwable => UnsupportedInputException::notAnArray('string'), ['givenType' => 'string']];
        yield 'undeclared' => [static fn(): Throwable => InvalidAttributeException::undeclared('App\\Dto'), ['class' => 'App\\Dto']];
    }

    /**
     * @param Closure(): Throwable $build
     * @param array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('failureData')]
    public function eachFailureCarriesItsData(Closure $build, array $data): void
    {
        $failure = $build();
        $carried = [];

        foreach (new \ReflectionObject($failure)->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            $value = $property->getValue($failure);

            if ($property->getDeclaringClass()->getName() === $failure::class && null !== $value && '' !== $value && [] !== $value) {
                $carried[$property->getName()] = $value;
            }
        }

        self::assertSame($data, $carried);
    }

    #[Test]
    public function theFactoriesThatTakeATextAreDeprecated(): void
    {
        foreach (['invalidDefinition', 'invalidParameter'] as $method) {
            self::assertMatchesRegularExpression('/@deprecated 4\.1\.0 Removed in 5\.0\.0/', (string) new \ReflectionMethod(InvalidRuleException::class, $method)->getDocComment(), $method);
        }
    }
}
