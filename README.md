Doctrine 1 ORM
=============
[![Build Status](https://github.com/diablomedia/doctrine1/workflows/Build/badge.svg)](https://github.com/diablomedia/doctrine1/actions?query=workflow%3ABuild)
[![codecov](https://codecov.io/gh/diablomedia/doctrine1/branch/master/graph/badge.svg)](https://codecov.io/gh/diablomedia/doctrine1)
[![Latest Stable Version](https://poser.pugx.org/diablomedia/doctrine1/v/stable)](https://packagist.org/packages/diablomedia/doctrine1)
[![Total Downloads](https://poser.pugx.org/diablomedia/doctrine1/downloads)](https://packagist.org/packages/diablomedia/doctrine1)
[![License](https://poser.pugx.org/diablomedia/doctrine1/license)](https://packagist.org/packages/diablomedia/doctrine1)
[![Psalm Type coverage](https://shepherd.dev/github/diablomedia/doctrine1/coverage.svg)](https://psalm.dev/)
[![Psalm level](https://shepherd.dev/github/diablomedia/doctrine1/level.svg?)](https://psalm.dev/)

A fork of the old school Doctrine1 repo that is maintained to the point that major blockers are fixed, and kept up to date to work with current PHP versions.

This fork is based on the final release of the original project (version 1.2.5), and releases will follow [semantic versioning](https://semver.org/). The first release of this fork is version 2.0.0.

## Tests

Run `composer install`, then `composer test` from the repository root. PHPUnit runs both the Doctrine and Eris suites. The tests use in-memory SQLite and mock adapters, so no database server is required. Install PDO SQLite and APCu to run the full suite. Composer enables APCu for the CLI process. The legacy APC and XCache driver tests use isolated substitutes for missing extension functions.

| Command | What it runs |
| --- | --- |
| `composer test-parallel` | Both suites with four ParaTest workers |
| `composer test-parallel-with-coverage` | Both suites in parallel with a merged Clover report at `tests/coverage/clover.xml` (used in CI) |
| `composer test -- --testsuite Doctrine` | Doctrine tests only |
| `composer test-properties` | Eris properties only |
| `composer test -- --group cache` | A PHPUnit group |
| `composer test -- --filter testUnknownConnectionThrows` | A single test |
| `composer test-with-coverage` | Both suites in serial with a Clover report at `tests/coverage/clover.xml` |

Use `composer test-parallel -- --processes=2` to change the worker count or `composer test` to run serially for debugging. Both coverage commands require Xdebug or PCOV.

PHPUnit discovers Doctrine tests in `tests/**/*TestCase.php` and properties in `tests/Property/*Test.php`. Use `Doctrine_UnitTestCase` for the shared Doctrine fixtures or `PHPUnit\Framework\TestCase` for standalone tests. Each database test gets a fresh connection. To reproduce a property failure, use the `ERIS_SEED` printed by Eris.

When a test writes files, use `$this->fixtureDirectory()` for a temporary directory or `$this->writeYamlFixture($yaml)` for a YAML file. These helpers on `Doctrine_UnitTestCase` isolate files per test and clean them up automatically. Each worker has its own PHP state, so exercise cache reuse within a single test.

Development checks use Psalm 6 or Psalm 7.0.5. PHP 8.6 requires Psalm 7; the 7.0 maintenance line is used because Psalm 7.11 crashes on PHP 8.6 when its analyzer reads the deprecated `SORT_LOCALE_STRING` constant.

GitHub Actions security checks use Zizmor 1.32.0. Run them locally with `uvx zizmor==1.32.0 .` (or add `--offline` to skip audits that require a GitHub API token).
