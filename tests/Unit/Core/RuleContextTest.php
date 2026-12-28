<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Tests\Unit\Core;

use Closure;
use DateTimeZone;
use KaririCode\Normalizer\Core\DataPath;
use KaririCode\Normalizer\Core\DateValue;
use KaririCode\Normalizer\Core\Keys;
use KaririCode\Normalizer\Core\RuleContext;
use KaririCode\Normalizer\Core\Words;
use KaririCode\Normalizer\Exception\InvalidRuleException;
use KaririCode\Normalizer\Exception\NormalizerCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: RuleContextTest ────────────────────────────────────────────
// The context and the helpers the rules share.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(RuleContext::class)]
#[CoversClass(DataPath::class)]
#[CoversClass(DateValue::class)]
#[CoversClass(Words::class)]
#[CoversClass(Keys::class)]
final class RuleContextTest extends TestCase
{
    #[Test]
    public function copiesKeepWhatTheyDoNotChange(): void
    {
        $context = new RuleContext(data: ['a' => 1], field: 'a', parameters: ['min' => 1]);
        $field = $context->withField('b');
        $parameters = $context->withParameters(['max' => 2, 'min' => 0]);

        self::assertSame([['a' => 1], 'b', ['min' => 1]], [$field->data, $field->field, $field->parameters]);
        self::assertSame([['a' => 1], 'a', ['min' => 0, 'max' => 2]], [$parameters->data, $parameters->field, $parameters->parameters]);
        self::assertSame(['min' => 1], $context->parameters);
        self::assertSame(['', [], []], [(new RuleContext())->field, (new RuleContext())->data, (new RuleContext())->parameters]);
    }

    #[Test]
    public function parametersAreReadWithTheirTypesChecked(): void
    {
        $context = new RuleContext(field: 'f', parameters: ['int' => 3, 'text' => 'x', 'list' => [1], 'null' => null, 'no' => false]);

        self::assertTrue($context->hasParameter('null'));
        self::assertFalse($context->hasParameter('missing'));
        self::assertNull($context->parameter('null', 'default'));
        self::assertSame('default', $context->parameter('missing', 'default'));
        self::assertNull($context->parameter('missing'));
        self::assertSame(3, $context->intParameter('int'));
        self::assertSame(7, $context->intParameter('missing', 7));
        self::assertSame('x', $context->stringParameter('text'));
        self::assertSame('y', $context->stringParameter('missing', 'y'));
        self::assertFalse($context->boolParameter('no', true));
        self::assertTrue($context->boolParameter('missing', true));
        self::assertFalse($context->boolParameter('missing', false));
        self::assertSame([1], $context->arrayParameter('list'));
    }

    /**
     * @return iterable<string, array{Closure(RuleContext): mixed, NormalizerCode, non-empty-string}>
     */
    public static function refusals(): iterable
    {
        yield 'int missing' => [static fn(RuleContext $c): mixed => $c->intParameter('missing'), NormalizerCode::MissingRuleParameter, 'needs the parameter "missing".'];
        yield 'int from text' => [static fn(RuleContext $c): mixed => $c->intParameter('text'), NormalizerCode::InvalidRuleParameter, 'must be an integer, string given.'];
        yield 'int from null' => [static fn(RuleContext $c): mixed => $c->intParameter('null', 1), NormalizerCode::InvalidRuleParameter, 'must be an integer, null given.'];
        yield 'string from an int' => [static fn(RuleContext $c): mixed => $c->stringParameter('int', 'default'), NormalizerCode::InvalidRuleParameter, 'must be a string, int given.'];
        yield 'string missing' => [static fn(RuleContext $c): mixed => $c->stringParameter('missing'), NormalizerCode::MissingRuleParameter, 'needs the parameter "missing".'];
        yield 'bool from an int' => [static fn(RuleContext $c): mixed => $c->boolParameter('int', false), NormalizerCode::InvalidRuleParameter, 'must be a boolean, int given.'];
        yield 'bool missing' => [static fn(RuleContext $c): mixed => $c->boolParameter('missing'), NormalizerCode::MissingRuleParameter, 'needs the parameter "missing".'];
        yield 'array from text' => [static fn(RuleContext $c): mixed => $c->arrayParameter('text'), NormalizerCode::InvalidRuleParameter, 'must be an array, string given.'];
        yield 'array missing' => [static fn(RuleContext $c): mixed => $c->arrayParameter('missing'), NormalizerCode::MissingRuleParameter, 'needs the parameter "missing".'];
    }

    /**
     * A parameter that is present is checked even when a default exists:
     * the default covers absence only.
     *
     * @param Closure(RuleContext): mixed $read
     * @param non-empty-string            $ending
     */
    #[Test]
    #[DataProvider('refusals')]
    #[Group('fail-closed')]
    public function wrongParametersAreTheApplicationsMistake(Closure $read, NormalizerCode $code, string $ending): void
    {
        $context = new RuleContext(field: 'age', parameters: ['int' => 3, 'text' => 'x', 'null' => null]);

        try {
            $read($context);
            self::fail('The parameter was accepted.');
        } catch (InvalidRuleException $exception) {
            self::assertSame($code, $exception->errorCode);
            self::assertStringContainsString('field "age"', $exception->getMessage());
            self::assertStringEndsWith($ending, $exception->getMessage());
        }
    }

    #[Test]
    public function fieldsAreFoundByDottedPathsLiteralKeysFirst(): void
    {
        $data = ['user' => ['name' => 'Ana', 'nick' => null], 'items' => ['x', 'y'], 'a.b' => 'literal', 'a' => ['b' => 'nested']];

        self::assertSame('Ana', DataPath::value($data, 'user.name'));
        self::assertSame('y', DataPath::value($data, 'items.1'));
        self::assertSame('literal', DataPath::value($data, 'a.b'));
        self::assertTrue(DataPath::exists($data, 'user.nick'));
        self::assertNull(DataPath::value($data, 'user.nick'));
        self::assertFalse(DataPath::exists($data, 'user.age'));
        self::assertNull(DataPath::value($data, 'user.age'));
        self::assertFalse(DataPath::exists($data, 'user.name.first'));
        self::assertFalse(DataPath::exists($data, 'missing'));
        self::assertTrue(DataPath::exists(['' => 1], ''));
    }

    #[Test]
    public function fieldsAreReplacedInACopy(): void
    {
        $data = ['user' => ['name' => ' Ana ', 'age' => 3], 'a.b' => 'literal', 'a' => ['b' => 'nested'], 'items' => ['x', 'y']];

        self::assertSame(['user' => ['name' => 'Ana', 'age' => 3], 'a.b' => 'literal', 'a' => ['b' => 'nested'], 'items' => ['x', 'y']], DataPath::with($data, 'user.name', 'Ana'));
        self::assertSame(['user' => ['name' => ' Ana ', 'age' => 3], 'a.b' => 'LITERAL', 'a' => ['b' => 'nested'], 'items' => ['x', 'y']], DataPath::with($data, 'a.b', 'LITERAL'));
        self::assertSame(['x', 'Y'], DataPath::with($data, 'items.1', 'Y')['items']);
        self::assertSame(['top' => 1], DataPath::with([], 'top', 1));
        self::assertSame(['new' => ['inner' => 1]], DataPath::with([], 'new.inner', 1));
        self::assertSame(['scalar' => ['inner' => 1]], DataPath::with(['scalar' => 'text'], 'scalar.inner', 1));
    }

    #[Test]
    public function datesAreReadStrictlyInTheirZone(): void
    {
        $utc = new DateTimeZone('UTC');
        $fortaleza = new DateTimeZone('America/Fortaleza');

        self::assertSame('2026-11-28 00:00:00 +00:00', DateValue::parse(value: '28/11/2026', format: 'd/m/Y', zone: $utc)?->format('Y-m-d H:i:s P'));
        self::assertSame('2026-11-28 00:00:00 -03:00', DateValue::parse(value: '28/11/2026', format: 'd/m/Y', zone: $fortaleza)?->format('Y-m-d H:i:s P'));
        self::assertSame('+02:00', DateValue::parse(value: '2026-11-28T10:00:00+02:00', format: 'Y-m-d\TH:i:sP', zone: $fortaleza)?->format('P'));
        self::assertNull(DateValue::parse(value: '31/02/2026', format: 'd/m/Y', zone: $utc));
        self::assertNull(DateValue::parse(value: '28/11/2026 10:00', format: 'd/m/Y', zone: $utc));
        self::assertNull(DateValue::parse(value: '2026-11-28', format: 'd/m/Y', zone: $utc));
        self::assertNull(DateValue::parse(value: '28/11/2026 25:00', format: 'd/m/Y H:i', zone: $utc));
    }

    #[Test]
    public function theZoneComesFromTheParameters(): void
    {
        self::assertSame('UTC', DateValue::zone(new RuleContext())->getName());
        self::assertSame('America/Fortaleza', DateValue::zone(new RuleContext(parameters: ['timezone' => 'America/Fortaleza']))->getName());

        foreach ([
            [['timezone' => ''], 'must be a time zone identifier.'],
            [['timezone' => 'Mars/Olympus'], 'must be a time zone identifier.'],
        ] as [$parameters, $ending]) {
            try {
                DateValue::zone(new RuleContext(field: 'd', parameters: $parameters));
                self::fail($ending);
            } catch (InvalidRuleException $exception) {
                self::assertSame(NormalizerCode::InvalidRuleParameter, $exception->errorCode);
                self::assertStringEndsWith($ending, $exception->getMessage());
            }
        }
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function phrases(): iterable
    {
        yield 'camelCase' => ['userName', ['user', 'Name']];
        yield 'PascalCase' => ['UserName', ['User', 'Name']];
        yield 'an acronym before a word' => ['HTTPServer', ['HTTP', 'Server']];
        yield 'an acronym at the end' => ['parseHTML', ['parse', 'HTML']];
        yield 'digits before a capital' => ['address2Line', ['address2', 'Line']];
        yield 'snake_case' => ['user_name', ['user', 'name']];
        yield 'kebab-case and spaces' => ['user-name  id', ['user', 'name', 'id']];
        yield 'accented letters' => ['éCafé', ['é', 'Café']];
        yield 'a combining mark' => ["cafe\u{0301}Bar", ["cafe\u{0301}", 'Bar']];
        yield 'nothing but separators' => ['__--', []];
        yield 'invalid UTF-8' => ["a\xFFb", ['a', 'b']];
    }

    /**
     * @param list<string> $words
     */
    #[Test]
    #[DataProvider('phrases')]
    public function wordsBreakAtCaseChangesAndSeparators(string $phrase, array $words): void
    {
        self::assertSame($words, Words::of($phrase));
    }

    #[Test]
    public function wordsAreCapitalizedOneLetterUp(): void
    {
        self::assertSame('Name', Words::capitalize('nAME'));
        self::assertSame('Ábaco', Words::capitalize('áBACO'));
        self::assertSame('Ação', Words::capitalize('aÇÃO'));
        self::assertSame('açãoRápida', Keys::camel('AÇÃO_RÁPIDA'));
        self::assertSame('', Words::capitalize(''));
    }

    /**
     * @return iterable<string, array{int|string, int|string, int|string}>
     */
    public static function keys(): iterable
    {
        yield 'camel to snake' => ['userName', 'user_name', 'userName'];
        yield 'snake stays snake' => ['user_name', 'user_name', 'userName'];
        yield 'kebab' => ['user-name', 'user_name', 'userName'];
        yield 'an acronym' => ['HTTPServer', 'http_server', 'httpServer'];
        yield 'screaming snake' => ['USER_ID', 'user_id', 'userId'];
        yield 'one word' => ['Name', 'name', 'name'];
        yield 'accents' => ['ÁreaÚtil', 'área_útil', 'áreaÚtil'];
        yield 'an integer key' => [7, 7, 7];
        yield 'no letters or digits' => ['__', '__', '__'];
    }

    #[Test]
    #[DataProvider('keys')]
    public function keysConvertBetweenSnakeAndCamelCase(int|string $key, int|string $snake, int|string $camel): void
    {
        self::assertSame($snake, Keys::snake($key));
        self::assertSame($camel, Keys::camel($key));
    }

    #[Test]
    public function arraysAreRenamedWithoutLosingAnEntry(): void
    {
        $data = ['userName' => 'ana', 'homeAddress' => ['streetName' => 'Rua A'], 0 => 'zero'];

        self::assertSame(['user_name' => 'ana', 'home_address' => ['streetName' => 'Rua A'], 0 => 'zero'], Keys::renamed(array: $data, rename: Keys::snake(...), recursive: false));
        self::assertSame(['user_name' => 'ana', 'home_address' => ['street_name' => 'Rua A'], 0 => 'zero'], Keys::renamed(array: $data, rename: Keys::snake(...), recursive: true));
        self::assertSame([['a_b' => 1], ['c_d' => 2]], Keys::renamed(array: [['aB' => 1], ['cD' => 2]], rename: Keys::snake(...), recursive: true));
        self::assertSame(['one_level' => ['two_levels' => ['three_levels' => 1]]], Keys::renamed(array: ['oneLevel' => ['twoLevels' => ['threeLevels' => 1]]], rename: Keys::snake(...), recursive: true));
        self::assertNull(Keys::renamed(array: ['userName' => 1, 'user_name' => 2], rename: Keys::snake(...), recursive: false));
        self::assertNull(Keys::renamed(array: ['outer' => ['aB' => 1, 'a_b' => 2]], rename: Keys::snake(...), recursive: true));
        self::assertSame(['outer' => ['aB' => 1, 'a_b' => 2]], Keys::renamed(array: ['outer' => ['aB' => 1, 'a_b' => 2]], rename: Keys::snake(...), recursive: false));
        self::assertSame([], Keys::renamed(array: [], rename: Keys::snake(...), recursive: true));
    }

    #[Test]
    public function filterKeysAreAListOfStringsAndIntegers(): void
    {
        self::assertSame(['id' => true, 3 => true], Keys::named(new RuleContext(parameters: ['keys' => ['id', 3]])));
        self::assertSame([], Keys::named(new RuleContext(parameters: ['keys' => []])));

        foreach ([
            [['keys' => ['id', 1.5]], 'must be a list of strings and integers, a list holding float given.'],
            [['keys' => ['a' => 'id']], 'must be a list of strings and integers, a map given.'],
            [['keys' => 'id'], 'must be an array, string given.'],
        ] as [$parameters, $ending]) {
            try {
                Keys::named(new RuleContext(field: 'f', parameters: $parameters));
                self::fail($ending);
            } catch (InvalidRuleException $exception) {
                self::assertSame(NormalizerCode::InvalidRuleParameter, $exception->errorCode);
                self::assertStringEndsWith($ending, $exception->getMessage());
            }
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function textWithANulByteIsNotADate(): void
    {
        $utc = new DateTimeZone('UTC');

        self::assertNull(DateValue::parse(value: "\0", format: 'd/m/Y', zone: $utc));
        self::assertNull(DateValue::parse(value: "28/11/2026\0", format: 'd/m/Y', zone: $utc));
        self::assertNull(DateValue::parse(value: "28/11/2026\0", format: 'd/m/Y+', zone: $utc));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aTimeZoneWithANulByteIsRefused(): void
    {
        $this->expectExceptionObject(InvalidRuleException::timezoneInvalid('d'));

        DateValue::zone(new RuleContext(field: 'd', parameters: ['timezone' => "UTC\0"]));
    }
}
