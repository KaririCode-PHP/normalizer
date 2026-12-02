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
}
