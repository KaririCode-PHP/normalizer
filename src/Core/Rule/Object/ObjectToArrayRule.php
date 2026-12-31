<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Object;

use DateTimeInterface;
use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Exception\InvalidRuleException;
use ReflectionClass;
use ReflectionParameter;
use TypeError;
use UnitEnum;

// ── Rule: ObjectToArrayRule ──────────────────────────────────────────
// Objects to maps of their public properties, and maps to objects.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes an object as the map of its public, initialized properties, as
 * get_object_vars() reads them from outside the class: private and
 * protected state never leaks, and property hooks run. With 'deep' (the
 * default), objects in those properties, and in arrays there, become
 * maps too; dates and enum cases stay objects, for datetime and enum to
 * convert. An object graph with a cycle is returned unchanged.
 * denormalize() builds 'class' from a map through its constructor, with
 * the map's entries as named arguments: entries no parameter names are
 * ignored, and a map that does not fit the constructor (a missing
 * argument, a value of another type) is returned unchanged.
 *
 * Preconditions: 'class', when set, names an instantiable class.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none on the object given; denormalize() runs the
 * constructor of 'class'.
 *
 * Example:
 *
 *     ['address' => [['object_to_array', ['class' => Address::class]]]]
 *
 * References: ADR-002; SPEC-002 §1.
 *
 * @internal
 */
final readonly class ObjectToArrayRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        $deep = $context->boolParameter('deep', true);

        if (!is_object($value) || self::kept($value)) {
            return $value;
        }

        return self::copy(object: $value, deep: $deep, path: []) ?? $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        $class = $context->hasParameter('class') ? self::target($context) : null;

        if ($class === null || !is_array($value)) {
            return $value;
        }

        $parameters = $class->getConstructor()?->getParameters() ?? [];
        $names = array_map(static fn(ReflectionParameter $parameter): string => $parameter->name, array_filter($parameters, static fn(ReflectionParameter $parameter): bool => !$parameter->isVariadic()));
        $name = $class->name;

        try {
            // `new` in this strict_types file checks the arguments without
            // coercion; ReflectionClass::newInstanceArgs() would cast "41"
            // to 41. The class is the application's, so Psalm cannot see it.
            /** @psalm-suppress MixedMethodCall Psalm cannot type the constructor of a class known only as a class-string (E-077) */
            return new $name(...array_intersect_key($value, array_flip($names)));
        } catch (TypeError) {
            return $value;
        }
    }

    #[\Override]
    public function name(): string
    {
        return 'object.to_array';
    }

    private static function kept(object $value): bool
    {
        return $value instanceof DateTimeInterface || $value instanceof UnitEnum;
    }

    /**
     * @param list<int> $path the ids of the objects being copied
     *
     * @return array<array-key, mixed>|null null when the object is on the path already
     */
    private static function copy(object $object, bool $deep, array $path): ?array
    {
        $id = spl_object_id($object);

        if (in_array(needle: $id, haystack: $path, strict: true)) {
            return null;
        }

        $properties = get_object_vars($object);

        return $deep ? self::walk(array: $properties, path: [...$path, $id]) : $properties;
    }

    /**
     * @param array<array-key, mixed> $array
     * @param list<int>               $path
     *
     * @return array<array-key, mixed>|null
     */
    private static function walk(array $array, array $path): ?array
    {
        // A new array: writing into this one would go through the PHP references of the object.
        $array = array_map(static fn(mixed $item): mixed => $item, $array);

        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($array as $key => $item) {
            if (is_array($item)) {
                $array[$key] = self::walk(array: $item, path: $path);
            } elseif (is_object($item) && !self::kept($item)) {
                $array[$key] = self::copy(object: $item, deep: true, path: $path);
            } else {
                continue;
            }

            if ($array[$key] === null) {
                return null;
            }
        }

        return $array;
    }

    /**
     * @return ReflectionClass<object>
     */
    private static function target(NormalizationContext $context): ReflectionClass
    {
        $class = $context->stringParameter('class');

        if (class_exists($class) && ($reflection = new ReflectionClass($class))->isInstantiable()) {
            return $reflection;
        }

        throw InvalidRuleException::classNotInstantiable($context->field);
    }
}
