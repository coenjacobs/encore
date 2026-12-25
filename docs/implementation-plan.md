# Encore 0.1.0 implementation plan

**Goal** — Run `encore check my-plugin.zip` or `encore check build/my-plugin/` as the last step of a build. Find broken file references in generated autoloaders before shipping the plugin. The [README](../README.md) describes the user experience.

The first release includes Composer, PHAR and Docker distribution. Build the test and analysis setup alongside the CLI so every subsequent change goes through the same checks as Mozart.

## What counts as a successful check?

Encore uses the files in the distribution as its only source of information. It needs no configuration, source checkout, WordPress installation, network access or original Composer manifest. Read the distribution in place and never execute its PHP, including an autoloader in the current working directory.

| Exit code | Proposed meaning |
|---|---|
| `0` | At least one supported loader or map was checked. All supported file references resolved with the exact spelling and case. |
| `1` | One or more required files are missing or have the wrong case. Show the expected path, referring file and line, and class name where applicable. |
| `2` | The check could not be completed. Explain unreadable input, an unrecognised distribution or an unsupported expression in a required path. Preserve any confirmed findings. |

Inspect Composer and Mozart bootstrap files, eagerly loaded files and classmaps, plus Jetpack classmaps. Resolve paths relative to each loader, including nested loaders. A PSR-4 search directory alone says nothing about which classes should exist. Leave general PHP analysis, WordPress assets, PHP version comparisons, source comparisons and automatic fixes for later.

## Work packages

Each numbered item can go to a separate worker thread. The owner of a feature supplies its tests. Agree the shared types in **01** before splitting up the implementation.

### 01 · Project and CLI foundation

- Create `coenjacobs/encore` with `bin/encore`, PSR-4 namespace `CoenJacobs\Encore`, PHP `^8.2`, `ext-zip`, Symfony Console and `nikic/php-parser`. Commit the lock file and resolve dependencies against PHP 8.2.
- Wire up `check <path>`, help and version output. Load only Encore's own dependencies. Define small interfaces for listing and reading files, collecting file references with source locations, and returning findings to the command.
- Set up PHPUnit's unit, integration and combined suites with shared helpers under `tests/Support/`. Add a command test for invalid input and a unit test for the result model.

**Done when** a fresh install runs the CLI and both test suites. A placeholder check must never report success.

### 02 · Development environment and GitHub Actions

**Depends on 01.** Own the Composer test scripts, tool configuration, Docker development stages, Compose services and CI workflow. Implement the [quality checks](#quality-checks) below. Provide the production Docker stages for **07** to finish.

**Done when** a contributor can run `docker compose run --rm builder composer test` from a fresh checkout after the documented setup, and GitHub Actions runs the same checks on pull requests and pushes to `main`.

### 03 · ZIP and directory readers

**Depends on 01.** Give both inputs the same case-sensitive index of relative file paths. Handle a ZIP's enclosing plugin directory, normalise separators and resolve `.` and `..` within the distribution. Read entries directly. Prevent traversal outside the input, including through symlinks. Report unreadable archives and ambiguous duplicate entries.

**Done when** equivalent ZIP and directory fixtures give the same lookup results, including on a case-insensitive host. A file outside the distribution cannot satisfy a reference.

### 04 · Discovery and path expressions

**Depends on 01.** Discover generated loaders and maps by their structure, wherever they live. Use the parser to resolve only the path expressions emitted by supported generators, including literals, concatenation, `__DIR__`, `dirname()`, `$vendorDir` and `$baseDir`. Keep source locations. Test with an in-memory reader while **03** is in progress.

**Done when** nested loaders resolve independently, unrelated PHP files are ignored, and unsupported expressions are reported without evaluating them.

### 05 · Autoloader checks

**Depends on 04.** Split the following work between threads if useful. Each inspector returns references through the same interface.

- **Composer and Mozart** — Follow bootstrap requirements, classmaps and eager file registrations, including `autoload_static.php` and standalone map files. Support custom Mozart dependency directories. Only require `platform_check.php` when the loader references it.
- **Jetpack** — Read the paths in `jetpack_autoload_classmap.php` independently of the standard Composer maps. Preserve every affected class when several classes share a missing file.

**Done when** each inspector passes positive and negative fixtures from its own generator, including a Jetpack failure alongside a clean Composer map.

### 06 · End-to-end checks and reporting

**Depends on 03 and 05.** Connect discovery, inspection and validation to the CLI. Collect all findings, group repeated references and produce stable, distribution-relative output. Make the exit codes above part of the integration tests.

**Done when** the [acceptance cases](#acceptance-cases) pass through the real command for ZIPs and directories. Start with one missing Composer class as soon as the first inspector is ready.

### 07 · Packaging and release automation

**Depends on 02 for builds and 06 for final verification.** Prepare the three [distribution channels](#distribution-and-releases) in parallel with feature work. Keep publishing credentials out of pull requests. Test the built packages before publishing.

**Done when** a release rehearsal produces installable packages from one revision and passes the same CLI tests through all three, without publishing anything.

### 08 · Documentation and first release

**Depends on 06 and 07.** Update the README and add installation, Docker, testing and release instructions under `docs/`. Include commands for each channel, exit codes, supported formats and limitations. Record the one-time Packagist and registry setup separately from the repeatable release steps.

**Done when** all three installation methods have been rehearsed in clean environments and the release runbook is ready. Keep the development notice. Publication is a future step outside this implementation phase.

## Quality checks

Use Mozart's [Composer scripts](https://github.com/coenjacobs/mozart/blob/e25c49818eda01672be122b3a9e8b117f9f43976/composer.json) and [GitHub Actions workflow](https://github.com/coenjacobs/mozart/blob/e25c49818eda01672be122b3a9e8b117f9f43976/.github/workflows/main.yml) as the baseline. Keep the same nine CI jobs after expanding the matrices.

| Composer script | Checks | PHP in CI |
|---|---|---|
| `test:lint` | `composer validate`, PHP_CodeSniffer 4 with PSR-12 and PHPCompatibility 10.1 for PHP 8.2–8.5 | 8.5 |
| `test:unit` | PHPUnit 11 unit suite | 8.2, 8.3, 8.4, 8.5 |
| `test:integration` | PHPUnit 11 integration suite | 8.2, 8.5 |
| `test:phpstan` | PHPStan 2, level 8 on `src/`, including deprecation rules | 8.5 |
| `test:phpmd` | PHPMD 2 with code size, clean code, controversial, design, naming and unused code rules on `src/` | 8.5 |

- Keep `composer test:phpunit` for both suites and `composer test` for lint, both suites and both analysers. Mirror Mozart's PHPUnit GitHub Actions printer and the PHPStan and PHPCS extension installers.
- Use the `PHP_VERSION` build argument and a shared Dockerfile with `base`, `builder`, `develop`, `packager` and `application` stages. Install ZIP support in the base stage. The local `builder` service mounts the checkout and includes Xdebug. CI runs `actions-tester` against the built source without a bind mount.
- Mozart's testing guide still mentions `test:docs`. Its active Composer scripts and workflow omit that check. Follow the active configuration.

## Acceptance cases

Keep small fixtures in the repository. Generate ZIPs from the same trees used for directory tests. Use historical releases as examples so CI can run offline.

| Fixture | Expected result |
|---|---|
| [WOOF by Category](https://wordpress.org/support/topic/critical-bug-in-v3-3-0-missing-composer-platform_check-php-causes-fatal/) | Pass with no platform check required, fail when required but missing, pass when restored. |
| [MCP Adapter](https://github.com/WordPress/mcp-adapter/issues/283) | A Jetpack map points `WP_CLI` and `WP_CLI_Command` at one omitted stub. Report both classes and one missing path. |
| Composer and Mozart together | Find a missing eager helper and an incorrectly cased class filename in different loaders, even when the plugin would activate. |
| Duplicate entries across generated maps | Report the broken target once with the relevant source locations. |
| PHP file containing a side effect | The side effect never runs, even when the command starts inside the inspected directory. |
| Corrupt ZIP, no supported loader or unresolved required path | Exit `2` with an actionable explanation. |

## Distribution and releases

Follow Mozart's [release workflow](https://github.com/coenjacobs/mozart/blob/e25c49818eda01672be122b3a9e8b117f9f43976/.github/workflows/release.yml) and [Docker tagging policy](https://github.com/coenjacobs/mozart/blob/e25c49818eda01672be122b3a9e8b117f9f43976/docs/docker.md), using Encore's `main` branch. Derive the released CLI version from the same tag across all channels.

| Channel | Deliverable |
|---|---|
| Composer | Register `coenjacobs/encore` on Packagist and configure updates from GitHub tags. Test both a global install and a project's `vendor/bin/encore`. Verify the exported package includes everything needed at runtime. |
| PHAR | Build `encore.phar` with production dependencies, attach it to the GitHub release and test direct download and Phive installation. |
| Docker | Publish `coenjacobs/encore` and `ghcr.io/coenjacobs/encore` for `linux/amd64`, `linux/arm64` and `linux/arm/v7`. Run from `/project` with the input mounted read-only. |

Keep registry publishing disabled until explicitly enabled. Once enabled, publish `dev` images after successful builds on `main`. On a published GitHub release, build the PHAR and versioned images from the release tag. Only advance `latest`, major and minor aliases for the highest stable version in each range. Keep a manual rebuild and retag workflow for existing releases. Include image details in release notes.

**Release check** — Verify the version, a clean ZIP, a broken ZIP and a directory through each distribution. Compare findings and exit codes. Confirm the three image architectures in both registries and repeat the checks against published downloads.
