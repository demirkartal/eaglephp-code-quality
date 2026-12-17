<?php

declare(strict_types=1);

/**
 * Guards `phpstan-candidate.neon`, the profile for rules we have not adopted yet.
 *
 * Structure: it must never be auto-loaded, and it must carry **no includes of its own**. A candidate
 * rule that reaches a consumer through `extra.phpstan.includes` can fail their build without an
 * opt-in, so that list stays exactly `["phpstan.neon"]`. An `includes: phpstan.neon` inside the
 * profile is just as bad: phpstan/extension-installer has already added it, and PHPStan aborts with
 * "These files are included multiple times" (measured 2026-12-12, the README example could not run).
 *
 * Behaviour: the toggle must actually reach PHPStan. The probe fixture is reported under the
 * candidate profile and passes under the shared baseline.
 */
$root = dirname(__DIR__);
$phpstan = $root . '/vendor/bin/phpstan';
$profile = (string) file_get_contents($root . '/phpstan-candidate.neon');

/** @var array{extra?: array{phpstan?: array{includes?: list<string>}}} $composer */
$composer = json_decode((string) file_get_contents($root . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);

$failures = [];

if (preg_match('/^includes\s*:/m', $profile) === 1) {
    $failures[] = 'phpstan-candidate.neon must not include another config: extension-installer already adds phpstan.neon, so PHPStan sees bleedingEdge/level10 twice.';
}

if (preg_match('/^\s+reportNestedTooWideType:\s*true\s*$/m', $profile) !== 1) {
    $failures[] = 'phpstan-candidate.neon must set featureToggles.reportNestedTooWideType: true.';
}

if (($composer['extra']['phpstan']['includes'] ?? []) !== ['phpstan.neon']) {
    $failures[] = 'extra.phpstan.includes must stay exactly ["phpstan.neon"] — the candidate profile is opt-in.';
}

if ($failures !== []) {
    fwrite(STDERR, implode("\n", $failures) . "\n");

    exit(1);
}

/**
 * @return array{0: int, 1: string}
 */
$run = static function (string $config) use ($phpstan): array {
    $command = sprintf(
        '%s %s analyse -c %s --no-progress --error-format=raw 2>&1',
        escapeshellarg(PHP_BINARY),
        escapeshellarg($phpstan),
        escapeshellarg($config),
    );

    $output = [];
    $exitCode = 0;
    exec($command, $output, $exitCode);

    return [$exitCode, implode("\n", $output)];
};

[$probeExit, $probeOutput] = $run($root . '/tests/phpstan-candidate-probe.neon');

if ($probeExit === 0) {
    fwrite(STDERR, "Expected the candidate profile to report tests/fixtures/CandidateProbe.php, but analysis passed.\n");

    exit(1);
}

if (! str_contains($probeOutput, 'can be narrowed to array<string, float>')) {
    fwrite(STDERR, "Expected a reportNestedTooWideType finding for CandidateProbe::points(), got:\n{$probeOutput}\n");

    exit(1);
}

[$controlExit, $controlOutput] = $run($root . '/tests/phpstan-candidate-control.neon');

if ($controlExit !== 0) {
    fwrite(STDERR, "The shared baseline must accept tests/fixtures/CandidateProbe.php, got:\n{$controlOutput}\n");

    exit(1);
}

echo "phpstan-candidate.neon carries no includes, stays opt-in and reaches PHPStan.\n";
