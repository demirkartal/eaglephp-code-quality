# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `phpstan-candidate.neon` — the profile for strict toggles we have not adopted in the baseline. It starts
  with `featureToggles.reportNestedTooWideType` (`bleedingEdge` leaves it off; it is the only strict toggle we
  have not taken). The file is **not** auto-loaded — `extra.phpstan.includes` stays `["phpstan.neon"]` — so a
  consumer opts in with an explicit include and a candidate rule can never fail a build nobody agreed to.
  Promoting a toggle into `phpstan.neon` is a **major** release.
- `composer analyse:candidate` (the candidate profile over this package's own tree) and
  `composer analyse:candidate-profile` (asserts the profile composes with the baseline, stays out of
  `extra.phpstan.includes`, and that `tests/fixtures/CandidateProbe.php` is reported only under it). Both run
  inside `composer check`.
- `tests/phpstan-candidate*.neon` + `tests/fixtures/CandidateProbe.php` — probe/control pair proving the toggle
  reaches PHPStan: reported with the candidate profile, accepted by the baseline.

### Fixed

- `phpstan-candidate.neon` no longer includes `phpstan.neon`. With `phpstan/extension-installer` — the
  documented default — that include made PHPStan abort with `These files are included multiple times:
  bleedingEdge.neon, config.level10.neon …` (exit 1), so the README's own opt-in example could not run.
  The file now carries the toggle only, exactly like `phpstan-next.neon`, and `analyse:candidate-profile`
  fails if an `includes` block comes back.

### Changed

- **BREAKING — the shared ruleset targets PHP 8.5.** `phpstan.neon` sets `phpVersion: 80500` and
  `composer.json` requires `php: ^8.5`. A consumer still on 8.4 now sees 8.5 findings (`#[\Override]`
  on interface properties, `curl_close()` deprecation), so this ships as a major release.
- `phpstan-next.neon` moves to `phpVersion: 80600`; the control config pins `80400` explicitly, so
  `analyse:next-profile` still proves the override reaches PHPStan instead of becoming a tautology.
- **`reportNestedTooWideType` is now part of the baseline**, promoted out of the candidate profile (which is
  deleted along with its probe/control fixtures, `phpstan-candidate.neon`, `analyse:candidate` and
  `analyse:candidate-profile`). Measured before the promotion across five packages: **18 findings**, all
  "return type can be narrowed" — two of them dead fields (`toDisplayRows()`'s always-`null` `local`,
  `checkOpcache()`'s always-`true` `ok`). The ecosystem is clean with the toggle on, so it ships enabled.

### Notes

- Measured 2026-12-08 on a 617-file host package: the candidate toggle reports 5 findings, all "return type can
  be narrowed". `checkAdvancedIsset` needs no entry — `phpstan-strict-rules`' `rules.neon` already sets it.

## [1.2.1] - 2026-12-08

### Changed

- Docs: the level-10 chain is named `phar://phpstan.phar/conf/config.level10.neon` (README ×3, AGENTS ×2).
  It is PHPStan's own phar file, not a file shipped in this package — the old wording sent a reader looking
  for `vendor/demirkartal/eaglephp-code-quality/config.level10.neon`, which does not exist.
- Docs: the core-stack examples now name the generation this release was verified on — PHPStan 2.4.0,
  strict-rules 2.1.3, phpunit 2.1.8, deprecation-rules 2.0.7, extension-installer 1.4.4.
- Verified on that generation (`composer check`, 9 steps, green): PHPStan 2.4.0 reports nothing new in this
  package's own `tests/` + `scripts/` tree. Declared floors are unchanged (`^2.3`, `^2.1`, `^2.0`, `^1.4`) —
  the constraints already admitted these versions, so this is a patch, not a tool-generation raise. Consumers
  resolving PHPStan 2.4.0 should still expect the identifiers named in 1.2.0 for *their* code.

## [1.2.0] - 2026-11-23

### Added

- `composer analyse:next-profile` — proves the PHP 8.5 forward profile: an 8.5-only probe (`array_first()`)
  passes under `phpstan-next.neon` and is rejected as unknown by the PHP 8.4 control config, and the profile
  is asserted to have no `includes` (the v1.0.1 regression).
- `composer analyse:extension-wiring` — asserts the consumer auto-wire contract in text form
  (`extra.phpstan.includes`, both `phar://phpstan.phar/conf/…` includes, `customRulesetUsed: true`,
  no `level:`, no `declare:`).
- PHPStan now analyses the package itself: `tests/phpstan.neon` covers `tests/` and `scripts/`, with
  `excludePaths` for the fixtures that belong to another tool (deliberate violations, Pint golden shape,
  PHP 8.5 probe).

### Changed

- Tool generation raised to what is actually tested: `phpstan/phpstan ^2.3`, `phpstan-strict-rules ^2.1`,
  `phpstan-phpunit ^2.1`, `tomasvotruba/type-coverage ^2.5`, `laravel/pint ^1.32`. Consumers resolve
  PHPStan 2.3 / strict-rules 2.1 on `composer update` — `^2.3` was already the transitive floor of
  strict-rules 2.1.1, so the declared `^2.2` was no longer reachable.
- CI runs `composer check` as a single step instead of a hand-kept command list, so
  `analyse:unchecked-merge` (and every future check) is enforced on PRs.
- README: refreshed core-stack versions, documented that Type Perfect ships **inside**
  `tomasvotruba/type-coverage`, that the level stays pinned to `config.level10.neon` (not `levelmax`),
  and that CI runs `composer check`.
- Verified against a downstream consumer (457 analysed files) on the new generation: Pint stays green, while
  PHPStan 2.3 / bleedingEdge / phpstan-phpunit 2.1 report findings that 2.2 did not — `assign.unused`,
  `assign.redundant`, `assign.overwritten`, `variable.unused`, `notIdentical.alwaysTrue`,
  `booleanNot.exprNotBoolean`, `foreach.valueOverwrite`, `staticMethod.impossibleType`, `phpunit.assertEmpty`.
  This package adds no rule of its own (1.2.0 stays a minor): those are real issues the newer tool surfaces, so
  expect to fix or baseline those identifiers after `composer update`.
- `AGENTS.md`: release policy (a rule **we** add that fails a consumer build is a major; a tool-generation
  raise is a minor) and the no-`composer.lock` policy are now written down.

### Removed

- `type_coverage.declare: 100` — deprecated no-op since type-coverage 2.5, where it aborts the PHPStan run.
  `declare(strict_types=1)` is still enforced by Pint's `declare_strict_types` fixer, so no analysis
  coverage is lost.

## [1.1.0] - 2026-09-20

### Added

- Enable `exceptions.check.missingCheckedExceptionInThrows` in the shared ruleset — require `@throws` for checked exceptions (everything except `LogicException` / `RuntimeException` by default).
- Smoke test `composer analyse:unchecked-merge` — proves consumer `uncheckedExceptionClasses` entries **merge** with the shared list (Logic/Runtime need not be re-listed).

### Changed

- README: document exception `@throws` as default; replace “optional override” with extending `uncheckedExceptionClasses` (merge vs `!:` replace); refresh Core stack resolve examples (PHPStan 2.2.14, Pint 1.32.1).

## [1.0.5] - 2026-09-02

### Added

- Pint PHPDoc rules: `phpdoc_array_type`, `phpdoc_list_type`, `phpdoc_summary`, `phpdoc_param_order`, deprecated tag removal (`phpdoc_no_access`, `phpdoc_no_package`), and related hygiene fixers — aligned with PHPStan Level 10 modern type notation.
- `scripts/audit-pint-rules.php` and `composer audit:pint` — reports explicit rule coverage vs recommended PHPDoc set.
- Pint PHPDoc smoke test (`composer format:rules-smoke`) and golden fixture.

## [1.0.4] - 2026-09-01

### Added

- Enable `reportUnsafeArrayStringKeyCasting: detect` in the shared ruleset — narrows array key types when decimal-int string keys may be silently cast to `int` at runtime (PHPStan 2.2+).

## [1.0.3] - 2026-09-01

### Changed

- Remove redundant `checkDynamicProperties` and `reportWrongPhpDocTypeInVarTag` from `phpstan.neon` — already enabled by `phpstan-strict-rules` (no behaviour change).
- README: document PHPStan “Want to go further?” alignment, strict-rules overlap, optional consumer overrides, and expanded core stack version table.

## [1.0.2] - 2026-09-01

### Fixed

- Include `phar://phpstan.phar/conf/config.level10.neon` so built-in PHPStan level rules (including `new.static` / `NewStaticRule`) are registered when `customRulesetUsed: true`. Previously only `parameters.level: 10` was set, leaving `usedLevel` at 0 and silently skipping level-0 rules.

### Added

- Regression fixture asserting `new.static` is reported for unsafe `new static()` usage.

## [1.0.1] - 2026-09-01

### Fixed

- Set `customRulesetUsed: true` in package `phpstan.neon` so PHPStan 2.x does not report "No rules detected" when the base ruleset is loaded via extension-installer.
- `phpstan-next.neon` no longer re-includes `phpstan.neon`; consumer `phpstan.next.neon` can safely include both project config and the vendor next profile without duplicate includes.

## [1.0.0] - 2026-09-01

### Added

- PHPStan Level 10 shared ruleset (`phpstan.neon`) with bleedingEdge, strict-rules, phpunit, deprecation-rules, and type-coverage.
- Type Perfect narrowing rules (`no_empty_on_object`, `no_isset_on_object`, `no_param_type_removal`).
- Forward-compat profile (`phpstan-next.neon`) targeting PHP 8.5 (`80500`).
- Laravel Pint config (`pint.json`) with `per` preset and strict import/PHPDoc rules.
- Composer `phpstan-extension` registration via `phpstan/extension-installer`.
- CI workflow: Composer validate, PHPStan integration fixture, Pint config check (PHP 8.4 and 8.5).

[1.2.0]: https://github.com/demirkartal/eaglephp-code-quality/releases/tag/v1.2.0
[1.1.0]: https://github.com/demirkartal/eaglephp-code-quality/releases/tag/v1.1.0
[1.0.5]: https://github.com/demirkartal/eaglephp-code-quality/releases/tag/v1.0.5
[1.0.4]: https://github.com/demirkartal/eaglephp-code-quality/releases/tag/v1.0.4
[1.0.3]: https://github.com/demirkartal/eaglephp-code-quality/releases/tag/v1.0.3
[1.0.2]: https://github.com/demirkartal/eaglephp-code-quality/releases/tag/v1.0.2
[1.0.1]: https://github.com/demirkartal/eaglephp-code-quality/releases/tag/v1.0.1
[1.0.0]: https://github.com/demirkartal/eaglephp-code-quality/releases/tag/v1.0.0
