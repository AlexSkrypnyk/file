# Contributing

Thank you for considering a contribution to this project. This guide covers setting up a local environment, running the linting, tests and benchmarks and updating the scaffold. To release a version, follow [`RELEASING.md`](RELEASING.md).

## Local setup

Requires PHP 8.3 or newer and Composer.

```bash
composer install
```

## Linting

`composer lint` runs PHP_CodeSniffer, PHPStan at level 9 and Rector in dry-run mode. CI fails on any violation unless the `CI_LINT_IGNORE_FAILURE` repository variable is set to `1`, which makes the lint step non-blocking. The test step has the same escape hatch in `CI_TEST_IGNORE_FAILURE`.

```bash
composer lint
composer lint-fix
```

## Testing

```bash
composer test
composer test-coverage
```

Coverage reports are written to `.logs/.coverage-html/index.html` and `.logs/cobertura.xml`.

Run a single file or a single test method with PHPUnit directly:

```bash
./vendor/bin/phpunit tests/Unit/FileTest.php
./vendor/bin/phpunit --filter testMethodName
```

## Benchmarking

`composer benchmark` runs PHPBench once and reports the timings. A comparison measures both revisions on the machine it runs on, so there's no stored baseline. The spread between 2 hosts is several times larger than the change most benchmarks are meant to detect.

`composer benchmark-compare` measures 2 checkouts back to back and asserts that no subject in the head one got slower by more than the threshold, which defaults to 15%.

Give the 2 checkouts names of the same length and the same toolchain. A subject that resolves against the working directory pays for every character of that path. A name 20 characters longer costs about as much as 4 extra directory levels, and the run reports that cost as a difference between the revisions. The script warns when the 2 paths differ in length.

```bash
composer benchmark

mkdir -p .artifacts/bench
git clone -q --no-hardlinks . .artifacts/bench/base
git -C .artifacts/bench/base checkout main
git clone -q --no-hardlinks . .artifacts/bench/head
cp -R vendor .artifacts/bench/base/vendor
cp -R vendor .artifacts/bench/head/vendor
composer benchmark-compare -- --base=.artifacts/bench/base --head=.artifacts/bench/head
```

Reports are written to `.logs/performance-report.*` as JSON, CSV and HTML.

## Coding standards

- All PHP files declare `strict_types=1`.
- Local variables and method arguments use `snake_case`; method names and class properties use `camelCase`.
- `NULL`, `TRUE` and `FALSE` are uppercase.
- Single quotes for strings, and every file ends with a newline.

## Rebuilding dependencies

```bash
composer reset
composer install
```

## Submit a change

Follow these rules for every pull request:

- Open the pull request against `main`.
- Add tests with every feature and every bug fix. A test for a bug fix fails without the fix.
- Make every check on the pull request pass. The `main` branch ruleset blocks the merge until they do.

The checks come from these workflows:

- `Test PHP`
- `Benchmark PHP`
- `Audit`, which scans the code with CodeQL and Semgrep

To report a security issue, follow [`SECURITY.md`](SECURITY.md) instead of opening a pull request.

## Maintain the project

Only the project's maintainers need the steps in this section.

### Update the scaffold

This project was generated from the [Scaffold](https://getscaffold.dev/) template. To pull the template's latest CI workflows, linting and test configuration and docs, ask Claude Code to "update scaffold". [`AGENTS.md`](AGENTS.md#updating-from-the-template) lists the steps it follows.

### Configure the GitHub repository

To apply the Scaffold repository settings, labels, security settings and tag ruleset to this project's GitHub repository, run this command in the project's root directory:

```bash
curl -fsSL https://getscaffold.dev/install.sh | bash -s -- github --no-github-ruleset
```

The command needs [GitHub CLI](https://cli.github.com) and a GitHub token in `SCAFFOLD_GITHUB_TOKEN`. The [GitHub repository setup](https://getscaffold.dev/github) page lists the permissions the token needs.

Keep `--no-github-ruleset`. The `main` ruleset requires the Codecov checks, and rebuilding it with this command keeps GitHub Actions checks only.

After you configure the repository, follow [Harden your project](https://getscaffold.dev/harden) for the security steps that only the project's owner can take, such as earning the OpenSSF Best Practices badge.
