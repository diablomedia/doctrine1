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
| `composer test-db -- sqlite` | Shared database tests on in-memory SQLite |
| `composer test-db -- mysql` | Shared database tests and MySQL-specific checks in Docker |
| `composer test -- --group cache` | A PHPUnit group |
| `composer test -- --filter testUnknownConnectionThrows` | A single test |
| `composer test-with-coverage` | Both suites in serial with a Clover report at `tests/coverage/clover.xml` |

Use `composer test-parallel -- --processes=2` to change the worker count or `composer test` to run serially for debugging. Both coverage commands require Xdebug or PCOV.

PHPUnit discovers Doctrine tests in `tests/**/*TestCase.php` and properties in `tests/Property/*Test.php`. Use `Doctrine_UnitTestCase` for the shared Doctrine fixtures or `PHPUnit\Framework\TestCase` for standalone tests. Each database test gets a fresh connection. To reproduce a property failure, use the `ERIS_SEED` printed by Eris.

The SQL binding properties check the SQL template before PDO prepares it, verify the parameters before execution, then check the stored or returned rows. Every seed runs the full set of delimiter cases and randomized combinations of quotes, backslashes, comment markers, and statement separators. Text after a separator is an inert marker. The alias property checks how each driver quotes identifier delimiters. To replay both with the same generated inputs, run the following commands.

```sh
ERIS_SEED=391 composer test-properties -- --filter 'SqlBindingPropertyTest|testQuotedAliasesPreserve'
ERIS_SEED=391 composer test-mysql -- --filter 'SqlBindingPropertyTest|testQuotedAliasesPreserve'
```

When a test writes files, use `$this->fixtureDirectory()` for a temporary directory or `$this->writeYamlFixture($yaml)` for a YAML file. These helpers on `Doctrine_UnitTestCase` isolate files per test and clean them up automatically. Each worker has its own PHP state, so exercise cache reuse within a single test.

### Static analysis and formatting

Run `composer static-analysis` for PHPStan and Psalm. Run `composer style-check` to run Rector first, then PHP CS Fixer, without changing files. Extra arguments such as `--diff` go to PHP CS Fixer only. All four tools check the library and tests, including test helpers and fixtures. Coverage reports and temporary files under `tests/DoctrineTest/doctrine_tests` are excluded.

Run `vendor/bin/php-cs-fixer fix` to apply the configured rules. The `@PER-CS` preset follows the latest PHP-FIG coding style supported by the installed fixer and uses short arrays (`[]`). Automatic class renaming is disabled because legacy classes and test models can have names that differ from their filenames.

PHPStan tracks existing test findings in `phpstan-tests-baseline.neon`. Psalm tracks them alongside the library findings in `psalm-baseline.xml`. When fixing a finding, remove its baseline entry or reduce its count. For dynamic record fields, document the model with `@property` and assert the expected hydration type before reading fields from a query result.

### Rector

Run `composer rector-check` to preview refactorings in `lib/` and `tests/`. CI runs this check once through `composer style-check` and fails if Rector proposes changes. Use `composer rector-fix` to apply them locally. Both commands accept paths, for example `composer rector-check -- tests/Ticket`.

Rector uses the PHP requirement in `composer.json` and selects PHPUnit rules for the installed version. Use `vendor/bin/rector list-rules` to inspect the rules. When raising a level in `rector.php`, review the dry run and include the resulting changes in the same pull request.

### Running the same tests on different drivers

The PHPUnit `database` group exercises connections, transactions, record persistence, table lookups, hydration, inheritance, collections and relationships, including circular links and collection ordering. It also covers boolean and enum conversion, validation and database constraints. Persistence tests check decimals, signed integers, dates, JSON, serialized arrays, text and binary data after a reload. Query tests cover SQL expressions, aliases, identifier quoting, query hooks, prepared statements, filters, conditional joins, self-referencing relationships, pagination, aggregates and subqueries. They also cover bulk updates and deletes, raw SQL, query copies, named queries and caching. The group also checks record hooks, array synchronization, cascading and soft deletes, audit history, translations, slug generation, search indexing and YAML fixture imports and exports. Schema tests cover model generation from live tables, table and index changes, composite keys, uniqueness checks, views and migration version tracking.

The shared tests also exercise sequence-generated IDs, independent counters and transaction recovery after validation or constraint failures. Cache and pessimistic locking tests cover expiration, renewal and rollbacks. Expression tests exercise nested functions, bound parameters, computed aliases and updates using stored values. The MySQL suite additionally checks native column metadata, foreign key enforcement, prefix indexes, session isolation levels, savepoint commits, date extraction, UUIDs, regular expressions, soundex and substring location. Two independent MySQL sessions verify lock handoff and cache visibility before and after commit.

The default and parallel suites run the shared tests on SQLite. These include database-backed ticket regressions, connection profiling and Eris properties that persist records. MySQL also exercises the schema generated by legacy ticket models, including foreign keys, cascades, collations and column comments.

Pass a driver to `composer test-db` to run the shared group plus any driver-specific integration tests. You can pass PHPUnit options after the driver. Keep running the default suite too. It also covers standalone unit tests, mock adapters, dialect-specific SQL and regressions that still fail on MySQL.

```sh
composer test-db -- sqlite
composer test-db -- mysql
composer test-db -- mysql --filter Doctrine_PagerTestCase
MYSQL_VERSION=8.0 composer test-mysql
MYSQL_VERSION=9 composer test-mysql
```

`composer test-mysql` is an alias for `composer test-db -- mysql`. Enable `pdo_mysql` in PHP CLI and start Docker with Linux containers and Docker Compose v2. Each run starts MySQL (8.4 by default) on a random port on `127.0.0.1` with a fresh password and a RAM-backed `tmpfs` capped at 2 GiB. The runner waits for a successful query and removes the container and its data on exit. The Build workflow runs MySQL 8.0, 8.4 and 9 on PHP 8.5 using the same Compose file.

In Codecov, filter by `mysql-8.0`, `mysql-8.4`, `mysql-9` or `sqlite` to see which lines each job covered. On pull requests and pushes to `master`, all three MySQL jobs use PCOV for line coverage. Every Sunday at 08:23 UTC, the MySQL jobs use Xdebug to collect branch and path coverage. The GitHub Actions summary shows lines covered per MySQL driver file and adds branch counts on weekly runs.

To reproduce the regular MySQL coverage run locally with PCOV, choose `8.0`, `8.4` or `9` for `MYSQL_VERSION`.

```sh
export MYSQL_VERSION=8.4
report="tests/coverage/mysql-${MYSQL_VERSION}.xml"
composer test-mysql -- --coverage-clover "$report"
php tools/mysql/coverage-summary.php "$report" --lines-only
```

For the weekly report, use Xdebug with the same version and report path.

```sh
XDEBUG_MODE=coverage composer test-mysql -- --path-coverage --coverage-clover "$report"
php tools/mysql/coverage-summary.php "$report"
```

To share an existing `Doctrine_UnitTestCase`, add `#[\PHPUnit\Framework\Attributes\Group('database')]` to the class or to individual methods if the class also contains SQLite-specific tests. Include all referenced models in `prepareTables()`, specify ordering when asserting row positions, and run both drivers. Use `self::USER_TABLES` for the default user fixture. Keep MySQL-specific checks in `tests/Integration/Mysql/*Test.php` with the same group. Driver startup lives in `tools/test-db.sh` and connection and schema setup live in `tests/Support/TestDatabase.php`.

## Mutation testing

Infection makes small changes to the library and checks whether PHPUnit detects them. By default, PHPStan then checks mutations that survive PHPUnit using the project's `phpstan.neon` and a 768 MB memory limit. Infection reports detections by each tool separately.

Infection is optional and installed separately so the main project can still run on PHP 8.2. Use PHP 8.3 or newer with Xdebug or PCOV, plus the normal test dependencies. Run both Composer installs with the same PHP version.

```sh
composer install
composer install --working-dir=tools/infection
composer test-mutations-report -- lib/Doctrine/Validator/Range.php tests/Validator/RangeTestCase.php --with-uncovered
```

On pull requests, CI runs Infection only when the diff adds or modifies PHP lines in `lib/`. Infection runs the initial PHPUnit and PHPStan checks, then mutates covered code on the changed lines. The job has a 15-minute timeout. Escaped mutants produce GitHub annotations with no minimum score required.

To check committed changes on a feature branch against an up-to-date `origin/master`, run the following command.

```sh
COMPOSER_PROCESS_TIMEOUT=0 composer test-mutations -- --git-diff-lines --git-diff-base=origin/master
```

Run `composer test-mutations` for all covered code in `lib/`. This can take hours. Use a disposable checkout for a full run because mutated fixture generators can leave files or permissions changed under `tests/`.

The default command streams results and writes three files under `tests/coverage/`.

| File | Contents |
| --- | --- |
| `infection-summary.log` | Infection's totals for the latest run, including focused runs |
| `infection-escaped.md` | Escape counts ranked by source file and mutator |
| `infection-escaped.jsonl` | One JSON object per escape with the file, line, mutator, ID and diff |

The escape reporter writes diffs to a temporary file as results arrive and publishes them when mutation testing finishes. Runs limited by source paths, test paths or mutant IDs write `infection-focused-escaped.md` and `infection-focused-escaped.jsonl`, keeping the full escape report available. Timeouts affect the score and have their own count in the summary.

With `jq`, inspect the escapes for one file. To rerun a mutation, pass its ID to `composer test-mutations` with `--id`.

```sh
jq -r 'select(.file == "lib/Doctrine/Query.php") | "\(.line)  \(.mutator)  \(.id)\n\(.diff)"' tests/coverage/infection-escaped.jsonl
id=$(jq -ner 'first(inputs | select(.file == "lib/Doctrine/Query.php") | .id)' tests/coverage/infection-escaped.jsonl) &&
    composer test-mutations -- lib/Doctrine/Query.php --id="$id"
```

Use `composer test-mutations-report` with a source file or small directory for detailed results. To check the tokenizer quickly, select its unit and property tests. Omit the test paths to collect coverage from both PHPUnit suites before running the tests that cover each mutation.

```sh
composer test-mutations-report -- lib/Doctrine/Query/Tokenizer.php tests/TokenizerTestCase.php tests/Property/QueryTokenizerTest.php
composer test-mutations-report -- lib/Doctrine/Query/Tokenizer.php --with-uncovered
```

The report command also replaces `tests/coverage/infection.html` and `tests/coverage/infection.log`. Keep these runs small because the HTML and text reporters hold results in memory. Add `--with-uncovered` to include untested code in the score. Review escaped mutations for missing assertions and uncovered mutations for missing test cases. Some changes preserve behavior, so review the diff before adding a test.

Timeouts count as escaped. If a score looks suspicious, rerun a single mutation with `--id=<hash> --noop --debug --log-verbosity=all`. This runs unchanged code, so a test failure can reveal a worker configuration problem. For example, warnings about `proc_nice()` in a restricted environment can fail tests that run in separate processes.

## Development checks

Each pull request and push to `master` runs PHPUnit, PHPStan and Psalm on PHP 8.2 through 8.6 with both current and lowest dependencies. The PHP 8.5 job with current dependencies also runs `composer validate --strict` and `composer style-check` and uploads SQLite line coverage from PCOV. Composer caches package downloads across runs and resolves dependencies for each job.

The Sunday build also resolves fresh dependencies on PHP 8.5 and runs the full SQLite suite in random order. To reproduce a failure, use the PHPUnit seed from the log with `composer test -- --order-by=random --random-order-seed=391`, replacing `391` with the reported seed. For a property failure, also set `ERIS_SEED` to the value printed by Eris.

The PHP build matrix uses Psalm 7.40.0 for both current and lowest dependencies. Psalm requires 64-bit PHP 8.2.27+, 8.3.16+, 8.4.3+, 8.5 or 8.6. The library's runtime requirements are unchanged.

The shared Psalm baseline includes findings from both dependency sets, including security diagnostics. Run `composer psalm -- --ignore-baseline` to review all findings. When upgrading Psalm, compare both dependency sets before updating `psalm-baseline.xml`. Regenerating it with current dependencies alone can drop entries needed by `--prefer-lowest`.

GitHub Actions security checks use Zizmor 1.32.0. Run them locally with `uvx zizmor==1.32.0 .` (or add `--offline` to skip audits that require a GitHub API token).
