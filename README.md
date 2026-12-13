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

Run `composer test` for the full suite or `composer test-properties` for the Eris property tests. To reproduce a property failure, run the command Eris prints with its `ERIS_SEED`.

Development checks use Psalm 6 or Psalm 7.0.5. PHP 8.6 requires Psalm 7; the 7.0 maintenance line is used because Psalm 7.11 crashes on PHP 8.6 when its analyzer reads the deprecated `SORT_LOCALE_STRING` constant.

GitHub Actions security checks use Zizmor 1.32.0. Run them locally with `uvx zizmor==1.32.0 .` (or add `--offline` to skip audits that require a GitHub API token).
