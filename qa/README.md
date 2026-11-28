# QA Harness (Development Only)

This directory is **not** part of the installable SMF package. It contains the
test suite that was executed against Download System 1.0.0: 203 dynamic
assertions plus 36 static checks (see `docs/TESTING-REPORT.md` in the package).

The harness runs the real, unmodified mod code against an in-memory SQLite mock
of the verified SMF 2.1.8 API surface. Delivery paths that terminate with
`die()` run in child processes (`scenario.php`) and report results through
`RESULT:<json>` markers.

## Requirements

- PHP 8.2+ CLI with the `pdo_sqlite`, `fileinfo`, `zip`, `hash`, and
  `mbstring` extensions.
- For the static hook-verification checks only: a pristine SMF 2.1.8 source
  tree, passed via the `SMF_SOURCE` environment variable.

## Running

From the repository root:

```bash
php qa/run_tests.php
php qa/static_checks.php            # SMF_SOURCE=/path/to/smf-2.1.8 php qa/static_checks.php
```

Both scripts exit non-zero on any failure.

## Files

- `smf-mock.php` — SMF 2.1.8 API mock over pdo_sqlite (in-memory database,
  `$smcFunc`, permission/session stubs, real language file loaded).
- `helpers.php` — assertion collector (`QaCollector`) and child-process runner.
- `scenario.php` — child-process scenarios (secure delivery, install/uninstall,
  duplicate install, fresh install).
- `run_tests.php` — the main 203-assertion suite across 21 groups.
- `static_checks.php` — 36 static checks: lint of every PHP file, package XML
  self-consistency, hook existence in the pristine SMF 2.1.8 tree, SQL safety
  scan, language key parity, asset presence.

## Layout expectation

The harness expects the package files (`package-info.xml`, `install.php`,
`Sources/`, `Themes/`, `docs/`) to live in the repository root — i.e. the
parent directory of `qa/`. It creates temporary storage directories under the
system temp path and never touches the repository's own files.
