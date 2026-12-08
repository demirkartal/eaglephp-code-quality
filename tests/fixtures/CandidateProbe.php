<?php

declare(strict_types=1);

namespace EaglePhpCodeQuality\Tests\Fixtures;

/**
 * Probe for `phpstan-candidate.neon`.
 *
 * Must be reported under tests/phpstan-candidate-probe.neon (candidate profile on) and must pass
 * under tests/phpstan-candidate-control.neon (shared baseline only). That difference is what
 * proves the profile reaches PHPStan instead of being an inert file.
 */
final class CandidateProbe
{
    /**
     * `reportNestedTooWideType`: the body only ever produces string keys.
     *
     * @return array<int|string, float>
     */
    public function points(): array
    {
        $points = [];
        $points['ttfb'] = 1.5;

        return $points;
    }
}
