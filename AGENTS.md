# AGENTS.md

This file provides guidance to AI agents when working with
code in this repository.


## Project Overview

A PHP 8.3+ library of file and directory manipulation utilities, consumed by
other projects via `composer require alexskrypnyk/file`. It also ships PHPUnit
assertion traits so consuming projects can assert on file and directory state in
their own tests.


## PHP Application Architecture


### Class Library

This project ships classes only - there is no CLI entry point:

- **Location:** `src/` directory, autoloaded PSR-4
- **Consumed by:** other projects, via `composer require`

Add classes under `src/` and cover each one with a test in `tests/Unit/`.


### Key Classes

- `File` - static utilities for file and directory manipulation
- `ContentFile` - file object with mutable content for batch processing,
  extends `SplFileInfo`
- `ContentFileInterface` - interface for file objects with mutable content
- `Tasker` - queue management for batch operations
- `Replacer` - pattern-based content replacement across file trees
- `Replacement` - a single named replacement rule with optional exclusions
- `Strings` (`src/Util/`) - string helpers shared across the library
- `DirectoryAssertionsTrait`, `FileAssertionsTrait` (`src/Testing/`) - PHPUnit
  assertions for directory and file state


### Namespace Structure

- Source code: `AlexSkrypnyk\File\`
- Tests: `AlexSkrypnyk\File\Tests\`
- Benchmarks: `AlexSkrypnyk\File\Benchmarks\`
- Autoloading: PSR-4 via Composer

## Commands

### Code Quality

```bash
# Run all linters (PHPCS, PHPStan, Rector)
composer lint

# Auto-fix code style issues
composer lint-fix

# Individual tools
./vendor/bin/phpcs # Check coding standards
./vendor/bin/phpcbf # Fix coding standards
./vendor/bin/phpstan # Static analysis (level 9)
./vendor/bin/rector --dry-run # Check Rector suggestions
```

Run `composer lint` until it passes. CI fails on any violation unless the
`CI_LINT_IGNORE_FAILURE` repository variable is set to `1`.

### Testing

```bash
# Run all PHPUnit tests (fast, no coverage)
composer test

# Run with coverage reports
composer test-coverage
# Coverage reports: .logs/.coverage-html/index.html, .logs/cobertura.xml

# Run specific test file
./vendor/bin/phpunit tests/Unit/FileTest.php

# Run specific test method
./vendor/bin/phpunit --filter testMethodName
```

### Benchmarking

```bash
# Run the suite once and report the timings
composer benchmark

# Measure two checkouts and assert the head against the base (used by CI)
composer benchmark-compare -- --base=.artifacts/bench/base --head=.artifacts/bench/head

# Run a single benchmark class
./vendor/bin/phpbench run benchmarks/TaskBench.php

# Run with detailed output
./vendor/bin/phpbench run --report=aggregate

# Verify a benchmark runs without paying for the full suite
./vendor/bin/phpbench run benchmarks/TaskBench.php --iterations=1 --revs=1
```

Reports are written to `.logs/performance-report.*` as JSON, CSV and HTML.

### Building

```bash
# Clean and reinstall dependencies
composer reset # removes vendor/, composer.lock
composer install
```

## Code Quality Standards

### Three-Layer Quality Stack

1. **PHP_CodeSniffer** - Drupal coding standards + strict types requirement
  - Config: `phpcs.xml`
  - Rules: Drupal standard, DrevOps standard, Generic.PHP.RequireStrictTypes
  - Relaxed rules in test files (long arrays, missing function, class and
    member variable docs)

2. **PHPStan** - Level 9 static analysis
  - Config: `phpstan.neon`
  - Ignores: untyped iterables, PHPBench attributes

3. **Rector** - PHP 8.3 modernization + code quality
  - Config: `rector.php`
  - PHP set: derived from the `composer.json` PHP requirement
  - Prepared sets: dead code, code quality, coding style, type declarations,
    PHPUnit code quality
  - Composer-based PHPUnit set

### Coding Conventions

- All PHP files must declare `strict_types=1`
- Use single quotes for strings (double quotes if containing single quote)
- All files must end with a newline character
- Local variables/method arguments: `snake_case`
- Method names/class properties: `camelCase`
- `NULL`, `TRUE` and `FALSE` are uppercase
- A catch block's variable name matches the exception type
  (`FileException $fileException`)
- Every class carries a doc comment; inline comments end with punctuation

### Recurring PHPStan Fixes

- Narrow `file_get_contents()` with `$this->assertIsString($content, 'message')`
- Remove always-true conditions in loops; use a constant instead
- Prefer a specific assertion over `assertTrue(TRUE, ...)`
- Suppress with `// @phpstan-ignore-next-line`, not a docblock

## Testing Patterns

### PHPUnit Structure

- `tests/Unit/` - unit tests
- `tests/Functional/` - tests that exercise the library through a registered
  stream wrapper
- `tests/Fixtures/` - fixture trees the tests copy and operate on

### Writing Tests

Tests run on PHPUnit 13 on PHP 8.4+ and on PHPUnit 12 on PHP 8.3, and the
`lowest` CI legs run them on PHPUnit 11. Use features all 3 versions support:

- Coverage attributes: `#[CoversClass(ClassName::class)]`
- Test attributes: `#[Test]` (optional, using `test` prefix is also fine)
- Data providers: `#[DataProvider('providerMethodName')]`

`LocationsTrait` from `alexskrypnyk/phpunit-helpers` manages the per-test
directories.


## CI/CD

GitHub Actions workflows test across:

- Operating systems: Linux (`ubuntu-latest`) and Windows (`windows-latest`);
  job names end with the OS, for example
  `PHP 8.4, Deps lowest, Symfony 8, ubuntu-latest`
- PHP versions: 8.3, 8.4, 8.5, 8.6; 8.5 and 8.6 install with
  `--ignore-platform-req=php+`
- Dependency sets: `normal` and `lowest`, installed with `--no-scripts`
- Every workflow starts from `permissions: {}` and grants each job only what
  it needs
- Symfony: 7.4 on PHP 8.3 and on `lowest`, 8.x on PHP 8.4+ `normal`, plus
  1 PHP 8.4 / `lowest` leg pinned to `symfony/filesystem` 8.x
- The Symfony 8.x `lowest` leg runs on Linux only
- Lint, coverage threshold and Codecov upload run on the Linux 8.4 / `normal`
  leg only, flagged with `primary: true` in the matrix

Key workflows:

- `.github/workflows/test-php.yml` - PHP testing
- `.github/workflows/benchmark-php.yml` - PHPBench. On a pull request it checks out the base and head revisions into `base/` and `head/`, measures both with one toolchain on one runner, and fails when a subject gets slower by more than 15%. On a push to `main` it measures the merged revision alone and replaces the table on the `Performance benchmarks` issue. Nothing is stored between runs, so there is no baseline to refresh. Benchmarks run without xdebug or pcov so timings are not distorted.
- `.github/workflows/audit.yml` - OpenSSF Scorecard on pushes to `main`, weekly and on branch protection changes; CodeQL and Semgrep (`p/php`) on every push and pull request. Results appear under **Security > Code scanning**.
- `.github/workflows/draft-release-notes.yml` - keeps the Release Drafter draft up to date on every push to `main`.
- `.github/workflows/update-dependencies.yml` - runs Renovate on demand; needs the `RENOVATE_TOKEN` secret.

## Releasing

`RELEASING.md` describes how to release the project: a release starts by
publishing the Release Drafter draft on the **Releases** page with a bare
version tag such as `1.2.3` on `main`. When asked to release a version, follow
it. Update it in the same change as any release workflow.


## Updating from the template

This project was generated from a template and can pull the template's latest
infrastructure (CI workflows, linting and test configuration, Docker, and docs)
at any time. When you are asked to "update scaffold", fetch the updater skill
from the template repository into the local `.claude/skills/` directory, then
invoke it:

1. Create the target directory if it does not exist:

   ```bash
   mkdir -p .claude/skills/update-consumer-scaffold
   ```

2. Find the tag of the latest template release:

   ```bash
   gh release view --repo AlexSkrypnyk/scaffold --json tagName --jq .tagName
   ```

3. Download the skill of that release, with `TAG` replaced by the tag from
   step 2. A published release can't change, so the skill is the one that
   release shipped:

   ```bash
   curl -fsSL https://raw.githubusercontent.com/AlexSkrypnyk/scaffold/refs/tags/TAG/.scaffold/skills/update-consumer-scaffold/SKILL.md -o .claude/skills/update-consumer-scaffold/SKILL.md
   ```

4. Invoke the `update-consumer-scaffold` skill and follow its steps.

The skill directory is fetched on demand and is git-ignored - it is not
committed to the project.

## Configure the GitHub repository

When you are asked to configure the project's GitHub repository (settings,
labels, security settings or rulesets), run the following command in the
project root:

```bash
curl -fsSL https://getscaffold.dev/install.sh | bash -s -- github
```

It needs GitHub CLI (`gh`) and a token in `SCAFFOLD_GITHUB_TOKEN`; it never
uses the logged-in `gh` account. It leaves the project files untouched. Add
`--dry-run` to print the changes without making them, and run with `--help`
for the section options.

Pass `--no-github-ruleset` unless asked to rebuild the `main` ruleset. Its
required checks include `codecov/patch` and `codecov/project`, and the ruleset
section keeps GitHub Actions checks only. After a job is added or renamed,
edit the required checks under **Settings > Rules > Rulesets** instead.
