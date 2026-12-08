# AGENTS.md — eaglephp-code-quality

`@demirkartal/eaglephp-code-quality` is a **dev-only** Composer package: a shared PHPStan Level 10 ruleset and
Laravel Pint profile for EaglePHP projects. It has no HTTP, DI, domain or runtime code.

Humans: `README.md` covers installation, PHPStan consumer config and Pint usage. This file is the tool-agnostic
agent contract: what is editable, what every consumer relies on, and how to verify a change.

## What this package owns

| Surface | File | Consumer contract |
| --- | --- | --- |
| PHPStan Level 10 | `phpstan.neon` + the phar's `config.level10.neon` chain | Auto-loaded through `phpstan/extension-installer`; consumers set paths/baseline only |
| PHP 8.5 forward profile | `phpstan-next.neon` | Optional sibling profile; overrides PHP version only (guarded by `composer analyse:next-profile`) |
| Candidate rules | `phpstan-candidate.neon` | Opt-in include only — never in `extra.phpstan.includes` (guarded by `composer analyse:candidate-profile`) |
| Pint PER profile | `pint.json` | Explicit `--config vendor/demirkartal/eaglephp-code-quality/pint.json` |
| Rule/tooling proofs | `scripts/`, `tests/` (`assert-*.php` + `fixtures/`) | Run through `composer check` |

## Consumer contract — never break

1. Do not tell a consumer to include `vendor/demirkartal/eaglephp-code-quality/phpstan.neon` manually.
2. Do not set `customRulesetUsed: true` in a consumer; this package declares it.
3. Do not tell a consumer to set only `parameters.level`; built-in rules come from the phar's level-10 chain.
4. Pint is not auto-wired; every consumer `format` / `format:check` must pass `--config`.
5. Consumers install from Packagist dist; do not teach path/junction wiring or sibling topology.
6. Keep the current rule invariants: 100% type coverage, Type Perfect narrowing, exception `@throws` checks,
   and the merge semantics of `exceptions.uncheckedExceptionClasses`.
7. `composer check` is the only verification entry point — CI runs exactly that script, so a new check must be
   added to `composer.json` and nothing else. Never re-list checks in the workflow.

## Release policy

- A change to **this package's own rules/config** that can fail a consumer build (a rule we add, a stricter
  default we set) is a **major** version.
- Raising the tool generation (PHPStan / Pint / type-coverage minimums) is a **minor**: the ruleset promise is
  unchanged, the newer tool simply reports more. A consumer may see *new* findings after `composer update` —
  those are real issues in the consumer's code, not a package BC break. Name the affected identifier families
  in the CHANGELOG so the consumer knows what to expect.
- Docs and assert-only changes are a **patch**; changes that never reach the repository get no CHANGELOG entry at all.
- `composer.lock` is not committed (library policy): CI resolves the newest allowed version. If a new tool patch
  turns CI red, tighten the constraint deliberately — do not add a lock file.

## Edit boundaries

- Edit `phpstan.neon`, `phpstan-next.neon`, `pint.json`, `scripts/**` and `tests/**` here.
- Do not edit `vendor/**`; it is dependency output.
- Do not hand-edit a consumer's baseline or silence a regression in this package.
- Rule changes reach every consumer on `composer update`: treat config changes as public API and add a
  `CHANGELOG.md` entry under the appropriate Keep-a-Changelog section.
- Fixtures under `tests/fixtures/` are intentional violations (or a Pint / PHP 8.5 golden shape); fix the
  rule/assertion, never "fix" the fixture.
- No legacy shims: when a new mechanism lands, remove the old writer and reader in the same change.

## Verify

```bash
composer check                     # the only entry point — CI runs exactly this on PHP 8.4 and 8.5
composer check:all                 # check + package test (the test is intentionally a no-op)
composer analyse:extension-wiring  # extra.phpstan.includes + phar include chain + customRulesetUsed
composer analyse:next-profile      # phpstan-next.neon: 8.5-only probe passes, 8.4 control rejects it
composer analyse:candidate         # phpstan-candidate.neon over this package's own tree
composer analyse:candidate-profile # candidate profile composes, stays opt-in, reaches PHPStan
composer analyse:rules-smoke       # new.static stays active
composer analyse:unchecked-merge   # uncheckedExceptionClasses merge stays active
composer format:rules-smoke        # Pint PHPDoc shaping
```

Run the narrowest command for the change, then the full `composer check` before handing off. A red smoke test is
a rule regression: fix the rule, not the fixture. Do not weaken a check to make the suite green.

## Scope

Keep this package generic. Do not add private host product names, sibling checkouts, junction/path-repository
instructions, monorepo topology or internal product names to this file, `README.md`, configs, fixtures or tests.

This file is **tool-neutral**: never name a specific agent product, and never reference editor/agent
configuration that lives only on a contributor's disk. Anything committed here must stay meaningful for someone
who clones the repository or installs the Packagist dist without any local agent tooling.
