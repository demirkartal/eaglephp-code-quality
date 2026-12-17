<?php

declare(strict_types=1);

/**
 * Guards `phpstan-next.neon`, the PHP 8.5 forward profile.
 *
 * Structure: the profile may override `phpVersion` only. Re-including
 * `phpstan.neon` breaks consumer `phpstan.next.neon` files (the v1.0.1 bug).
 *
 * Behaviour: the override must actually reach PHPStan. An 8.5-only function is
 * accepted at 80500 and reported as unknown at 80400.
 */
$root = dirname(__DIR__);
$phpstan = $root . '/vendor/bin/phpstan';
$profile = (string) file_get_contents($root . '/phpstan-next.neon');

$structural = [];

if (str_contains($profile, 'includes')) {
    $structural[] = 'phpstan-next.neon must not include another config (v1.0.1 regression).';
}

if (preg_match('/^\s*phpVersion:\s*80600\s*$/m', $profile) !== 1) {
    $structural[] = 'phpstan-next.neon must set exactly `phpVersion: 80600`.';
}

if ($structural !== []) {
    fwrite(STDERR, implode("\n", $structural) . "\n");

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

[$nextExit, $nextOutput] = $run($root . '/tests/phpstan-next-profile.neon');

if ($nextExit !== 0) {
    fwrite(STDERR, "PHP 8.6 profile rejected tests/fixtures/NextOnlyProbe.php:\n{$nextOutput}\n");

    exit(1);
}

[$controlExit, $controlOutput] = $run($root . '/tests/phpstan-next-control-84.neon');

if ($controlExit === 0) {
    fwrite(STDERR, "Expected the PHP 8.4 control run to reject array_first(), but analysis passed.\n");

    exit(1);
}

if (! str_contains($controlOutput, 'array_first') || ! str_contains($controlOutput, 'not found')) {
    fwrite(STDERR, "Expected array_first() to be unknown at phpVersion 80400, got:\n{$controlOutput}\n");

    exit(1);
}

echo "phpstan-next.neon overrides phpVersion only and reaches PHPStan.\n";
