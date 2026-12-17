<?php

declare(strict_types=1);

/*
 * The workload of the lane normalizer-normalize, for kcode perf:cachegrind
 * (Specification 4.8.1 §13.4, E-078): an application normalizes the data it
 * answers with on the requests it serves. Devkit passes the number of passes
 * in $argv[1] and counts the instructions of one steady pass. A pass
 * normalizes the README's record 1,000 times with its rule map: a date, an
 * enum, a float, a boolean and a map of keys. It reads every result
 * (E-094), and a run whose count of normalized fields differs from the
 * expected one fails (ADR-009).
 */

use KaririCode\Normalizer\Core\NormalizerEngine;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// The cycle collector runs when its root buffer fills, at sizes unrelated to the
// normalizer, and would move a count from one run to the next (§13.4).
gc_disable();

const LANE_NORMALIZATIONS = 1_000;

enum LaneStatus: string
{
    case Active = 'active';
    case Blocked = 'blocked';
}

$engine = new NormalizerEngine();
$map = [
    'createdAt' => [['datetime', ['timezone' => 'UTC']]],
    'status' => [['enum', ['enum_class' => LaneStatus::class]]],
    'total' => ['float_to_string'],
    'paid' => ['bool_to_string'],
    'meta' => [['snake_case_keys', ['recursive' => true]], 'sort_keys'],
];
$record = [
    'createdAt' => new DateTimeImmutable('2026-12-02 10:30:00.25', new DateTimeZone('America/Fortaleza')),
    'status' => LaneStatus::Active,
    'total' => 0.1 + 0.2,
    'paid' => false,
    'meta' => ['sourceChannel' => 'web', 'campaignName' => 'natal'],
];

$passes = (int) ($argv[1] ?? 1);
$normalized = 0;
for ($pass = 0; $pass < $passes; ++$pass) {
    for ($i = 0; $i < LANE_NORMALIZATIONS; ++$i) {
        $plain = $engine->normalize($record, $map)->converted;
        $normalized += $plain['status'] === 'active' ? count($plain) : 0;
    }
}

if ($normalized !== $passes * LANE_NORMALIZATIONS * 5) {
    fwrite(STDERR, sprintf("The lane normalized %d of %d fields.\n", $normalized, $passes * LANE_NORMALIZATIONS * 5));
    exit(1);
}
