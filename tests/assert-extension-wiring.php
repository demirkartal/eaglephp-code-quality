<?php

declare(strict_types=1);

/**
 * Guards the consumer auto-wire contract in text form.
 *
 * Consumers never include the base ruleset by hand: `phpstan/extension-installer`
 * reads `extra.phpstan.includes` from this package's composer.json on install.
 * If either side of that wiring (or the bundled phar include chain) drifts, every
 * consumer silently loses the Level 10 ruleset — so assert the shape here.
 */
$root = dirname(__DIR__);
$composerPath = $root . '/composer.json';
$neonPath = $root . '/phpstan.neon';

/** @var array{require?: array<string, string>, extra?: array{phpstan?: array{includes?: list<string>}}} $composer */
$composer = json_decode((string) file_get_contents($composerPath), true, 512, JSON_THROW_ON_ERROR);
$neon = (string) file_get_contents($neonPath);

$includes = $composer['extra']['phpstan']['includes'] ?? [];
$requires = $composer['require'] ?? [];

$failures = [];

if ($includes !== ['phpstan.neon']) {
    $failures[] = 'composer.json extra.phpstan.includes must be exactly ["phpstan.neon"] (extension-installer entry point).';
}

if (! is_file($neonPath)) {
    $failures[] = 'phpstan.neon is missing — extra.phpstan.includes points at nothing.';
}

if (! array_key_exists('phpstan/extension-installer', $requires)) {
    $failures[] = 'phpstan/extension-installer must stay in require — otherwise no consumer auto-loads the ruleset.';
}

foreach (['phar://phpstan.phar/conf/bleedingEdge.neon', 'phar://phpstan.phar/conf/config.level10.neon'] as $include) {
    if (! str_contains($neon, $include)) {
        $failures[] = "phpstan.neon must include {$include}.";
    }
}

if (preg_match('/^\s*customRulesetUsed:\s*true\s*$/m', $neon) !== 1) {
    $failures[] = 'phpstan.neon must declare `customRulesetUsed: true` (the bundled level-10 chain supplies built-in rules).';
}

if (preg_match('/^\s*phpVersion:\s*80500\s*$/m', $neon) !== 1) {
    $failures[] = 'phpstan.neon must target `phpVersion: 80500` (PHP 8.6 lives in phpstan-next.neon).';
}

if (preg_match('/^\s*level:\s*/m', $neon) === 1) {
    $failures[] = 'phpstan.neon must not set `level:` — built-in rules come from config.level10.neon.';
}

if (preg_match('/^\s*declare:\s*100\s*$/m', $neon) === 1) {
    $failures[] = 'type_coverage.declare is a deprecated no-op since type-coverage 2.5; strict_types belongs to Pint.';
}

if ($failures !== []) {
    fwrite(STDERR, implode("\n", $failures) . "\n");

    exit(1);
}

echo "PHPStan extension wiring contract is intact.\n";
