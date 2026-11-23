<?php

declare(strict_types=1);

namespace EaglePhpCodeQuality\Tests\Fixtures;

/**
 * Probe for the PHP 8.5 forward profile: `array_first()` exists only in PHP 8.5.
 *
 * Must pass under phpVersion 80500 (tests/phpstan-next-profile.neon) and must be
 * rejected as `function.notFound` under phpVersion 80400 (tests/phpstan-next-control-84.neon).
 */
final class NextOnlyProbe
{
    /**
     * @param list<int> $numbers
     */
    public function firstOrZero(array $numbers): int
    {
        $first = array_first($numbers);

        return is_int($first) ? $first : 0;
    }
}
