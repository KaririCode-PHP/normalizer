# SPEC-001: KaririCode\Normalizer 4.x — The Engine

- **Version:** 4.x
- **Standards:** KaririCode Specification 4.11.0; ARFA 1.3 level 1 (Core); OWASP ASVS 5.0 level 2
- **Error code block:** NRM 3600–3699 (ADR-004)

## 1. Purpose

Convert the fields of an array, or the declared properties of an
object, into plain forms with a map of rules, and convert plain forms
back with the same map; fill copies of DTOs with the values read back.
A value a rule cannot convert is returned unchanged; setup mistakes are
refused on the first call. The rules are specified in SPEC-002.

## 2. Architecture

```
src/
├── Attribute/      Normalize
├── Configuration/  NormalizerConfiguration
├── Contract/       NormalizationRule, NormalizationContext, RuleRegistry
├── Core/           NormalizerEngine, RuleContext, InMemoryRuleRegistry, DataPath;
│   │               AttributeNormalizer, AttributeRules, PropertyType;
│   │               DateValue, Identity, Keys, Words (used by the rules)
│   ├── Result/     NormalizationResult, FieldChange, DenormalizedObject
│   └── Rule/       Object/, Type/, Collection/, Format/, Filter/ — the 17 rules
├── Event/          NormalizationStartedEvent, NormalizationCompletedEvent, Operation
├── Exception/      NormalizerCode, the marker NormalizerException and five final exceptions
├── Integration/    NormalizationProcessor, DenormalizationProcessor (contract Processor)
└── Provider/       NormalizerServiceProvider (kariricode/contract ServiceProvider)
```

```
normalize(data, map) / denormalize(data, map)
  ├── plan: every field's definitions resolved through the registry      (InvalidRuleException)
  │         denormalize: the fields and each field's list reversed
  ├── NormalizationStartedEvent(fields of the map, operation) ─► observer
  ├── context = RuleContext(data)
  ├── converted = data
  ├── per field of the plan, when DataPath::exists(converted, field):
  │     value = DataPath::value(converted, field)
  │     per definition: value = rule->normalize|denormalize(value, context(field, parameters))
  │                     FieldChange(field, rule name, before, after) when value !== before and tracking is on
  │     converted = DataPath::with(converted, field, value)
  ├── NormalizationResult(original: data, converted, changes)
  └── NormalizationCompletedEvent(result, operation, durationMs) ─► observer
```

## 3. Rules and Definitions

`NormalizationRule::normalize(mixed $value, NormalizationContext $context): mixed`
writes the plain form; `denormalize()` reads it back; `name()` names the
rule in changes (`type.int_to_string`).

| ID | Invariant |
|---|---|
| R-1 | A rule holds no state between calls; built-in rules are `final readonly`. |
| R-2 | A rule reads its parameters through the context's typed readers before it reads the value. |
| R-3 | A value a rule does not handle, or cannot convert, is returned unchanged (`===`). |
| R-4 | `denormalize(normalize(v))` is `v` for every value the rule converts, except for rules whose loss is documented (`sort_keys`, `unique_values`, `compact`, the filters). |

A map is `array<field, list<definition>>`; a definition is

| Form | Meaning |
|---|---|
| `'alias'` | the registered rule, no parameters |
| a `NormalizationRule` | that rule, no parameters |
| `['alias']`, `[rule]` | the same |
| `['alias', ['name' => value, …]]`, `[rule, [...]]` | the rule with parameters |

| Mistake | `InvalidRuleException` |
|---|---|
| a field's rules not a list | 3603 "the rules of a field are a list" |
| a definition of another shape, or a list of more than two items | 3603 "a rule is an alias, a NormalizationRule, or [alias or rule, parameters]" |
| a first item that is neither an alias nor a rule (an empty list included) | 3603 "the first item names the rule, by alias or as a NormalizationRule" |
| parameters that are not an array keyed by name | 3603 "the parameters of a rule are a map of names to values" |
| an unknown alias | 3602 |

Every definition of the map is checked before the started event and
before any rule runs. The fields run in the order of the map, and each reads what
the ones before it left; `denormalize()` runs the fields, and each field's
definitions, in reverse order (ADR-002, ADR-010).

## 4. The Context

`NormalizationContext` exposes `$field` (the dotted path being
converted), `$data` (the input as it came, before any rule ran) and
`$parameters` (those of the rule being applied), and reads parameters:

| Method | Returns | Throws |
|---|---|---|
| `hasParameter(name)` | whether the definition set it | — |
| `parameter(name, default)` | the value, or the default when absent | — |
| `stringParameter(name, default)` | a string | 3604 when absent without a default; 3605 for another type |
| `intParameter(name, default)` | an int | the same |
| `boolParameter(name, default)` | a bool | the same |
| `arrayParameter(name)` | an array | 3604 when absent; 3605 for another type |

A parameter that is present is checked even when a default exists.
`withField()` and `withParameters()` return copies; parameters merge
over the ones already there. `Core\DataPath` reads and writes fields by
dotted path: a key that contains dots itself is matched first; writing
replaces a non-array on the way with an array.

A map can name a field and a field inside it (ADR-010). With `sort_keys` on
`order` and a rule on `order.id`, in either order, both results stay. A path
names a value where it is at its turn: a field that an earlier one removed is
left out, and after a rule that renames the keys of `order`, a later field
uses the new name.

## 5. The Registry

`RuleRegistry::register(alias, rule)`, `resolve(alias)`, `has(alias)`,
`aliases()`. `InMemoryRuleRegistry::withDefaults()` registers the 17
rules of SPEC-002 under their aliases, in the order of its tables.

| Mistake | Exception |
|---|---|
| an alias registered twice | `InvalidRuleException` 3601 |
| resolving an alias nobody registered | `InvalidRuleException` 3602 |
| an empty alias | `InvalidRuleException` 3603 |

## 6. Results

`NormalizationResult(original, converted, changes)`:

| Member | Gives |
|---|---|
| `get(field)` | the converted value at a dotted path, null when absent |
| `wasChanged()` | whether `converted !== original` |
| `isFieldChanged(field)` | whether the value at the path differs |
| `changedFields()` | the fields with changes, once each, in the order they changed |
| `changesFor(field)` | that field's `FieldChange`s, in order |
| `changeCount()` | the number of changes |

`FieldChange(field, ruleName, before, after)` records one rule that
changed a value. `DenormalizedObject(object, result)` is what
`AttributeNormalizer::denormalize()` returns.

## 7. Attributes

`#[Normalize(...$rules)]` on a property (repeatable) opts it in with
definitions as in §3, given positionally; named arguments throw
`InvalidRuleException` 3606. A property without rules is carried as it
is.

`AttributeNormalizer(engine, PropertyInspector, PropertyChangeApplier)`:

| Method | Does |
|---|---|
| `normalize(object): NormalizationResult` | inspects the object for `#[Normalize]` and normalizes the declared properties' values, keyed by property name |
| `denormalize(array data, object target): DenormalizedObject` | reads the target's declarations from its class (`AttributeRules::of()`, no values, so its typed properties may be uninitialized), keeps the keys of declared properties, denormalizes them and writes each value into a copy of the target through the applier, one property at a time; the target itself when nothing applies |

| ID | Invariant |
|---|---|
| A-1 | Only properties with `#[Normalize]` are read or written; other keys are ignored. |
| A-2 | An object whose class declares no `#[Normalize]` property throws `InvalidAttributeException` 3631, both ways. |
| A-3 | A value is written only when it fits the property's settable type as strict_types would (`Core\PropertyType`); it is never converted there. Otherwise, or when the applier rejects it (a kariricode/contract `Runtime` exception), `PropertyMismatchException` 3630 names `Class::$property` and the value's type, with the applier's exception as `getPrevious()`. |
| A-4 | The target and every object passed in are never modified. |

## 8. Configuration and Events

`NormalizerConfiguration(trackChanges: true)`: whether results record
`FieldChange`s.

The observer (`?Closure`, called with the event object) receives, per
call whose map was accepted:

| Event | Properties | When |
|---|---|---|
| `NormalizationStartedEvent` | `fields` (the map's fields), `operation` (`Operation::Normalize` or `Operation::Denormalize`), `timestamp` (Unix seconds, float) | before the first field |
| `NormalizationCompletedEvent` | `result`, `operation`, `durationMs` (monotonic) | after the last field |

A call whose map is refused emits nothing; one whose rule throws emits
only the started event. Observer exceptions propagate.

## 9. Integrations

| Class | Contract | Input | Output |
|---|---|---|---|
| `NormalizationProcessor(engine, map)` | `Processor` | an array of fields | `normalize()->converted` |
| `DenormalizationProcessor(engine, map)` | `Processor` | an array of fields | `denormalize()->converted` |

Input of another type throws `UnsupportedInputException` 3640.

`NormalizerServiceProvider(configuration, observer)` binds, as
singletons: `RuleRegistry` (the defaults), `NormalizerEngine` (that
registry, the configuration and observer) and `AttributeNormalizer` (the
container's `PropertyInspector` and `PropertyChangeApplier`). A binding
of the wrong type throws `ConfigurationException` 3620.

## 10. Errors

| Code | Exception | Family |
|---|---|---|
| 3601 duplicate alias, 3602 unknown alias, 3603 invalid definition or empty alias, 3604 missing parameter, 3605 invalid parameter, 3606 named attribute arguments | `InvalidRuleException` | Configuration |
| 3620 | `ConfigurationException` | Configuration |
| 3630 | `PropertyMismatchException` | Validation |
| 3631 | `InvalidAttributeException` | Configuration |
| 3640 | `UnsupportedInputException` | Validation |

Messages start with `[NRM_<code>]` and name fields, aliases, parameters,
properties and types, never values.
