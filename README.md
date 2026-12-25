# Encore

Checks whether the files your autoloaders expect to find actually made it into your WordPress plugin. Give Encore the ZIP file you're about to distribute and it'll tell you which files are missing and where they're referenced.

> Encore is in development. Version 0.1.0 hasn't been published yet. You can [try it with Docker](docs/docker.md) from a checkout.

## How it works

You've installed your dependencies using Composer, generated an optimised autoloader and built a ZIP file of your plugin. You've even installed the plugin on a clean WordPress installation and activated it successfully. What could possibly go wrong?

Well, let's say you've included a stub for `WP_CLI` in your test suite. Composer picked it up when generating the classmap. In `vendor/composer/autoload_classmap.php` you'll find an entry like this.

```php
'WP_CLI' => $baseDir . '/tests/Stubs/WpCli.php',
```

You have no intention of distributing your test suite with your plugin, so you've added `/tests` to your `.distignore` file. The file is gone, but the entry in your classmap is still there.

Now imagine another plugin wants to register a WP-CLI command.

```php
if ( class_exists( 'WP_CLI' ) ) {
    // Register a command.
}
```

Your autoloader will try to load a file that doesn't exist. And yes, [this has actually happened](https://github.com/WordPress/mcp-adapter/issues/283).

Encore reads the generated autoloaders in your ZIP file and checks the paths they reference against the contents of the archive. You don't even have to know which other plugin to install to reproduce the problem.

```text
$ encore check my-plugin.zip
  Missing file: my-plugin/tests/Stubs/WpCli.php
  Referenced by: my-plugin/vendor/composer/autoload_classmap.php:42
  Class: WP_CLI
```

In this case, add `/tests/` to Composer's `autoload.exclude-from-classmap` setting and regenerate the autoloader before building the ZIP file.

## Installation

It's best to keep Encore separate from the plugin you're checking. Once the first release is published, you can install it as a global dependency with Composer.

```sh
composer global require coenjacobs/encore
```

See the [installation guide](docs/installation.md) for Docker, PHAR and Composer instructions. The examples below assume you have `encore` on your path.

## Usage

Run Encore as the last step in your build process, once you've created the ZIP file you're going to distribute.

```sh
wp dist-archive . ../my-plugin.zip
encore check ../my-plugin.zip
```

If you distribute your plugin as a directory, you can check that directly as well.

```sh
encore check build/my-plugin/
```

Encore reports each missing file once, with all the places that reference it. Paths start at the root of the ZIP or directory you gave it, so you'll see `my-plugin/` in the output if your ZIP includes that directory.

Use the exit code to stop your build if anything goes wrong.

| Exit code | What happened? |
|---|---|
| `0` | Encore checked at least one supported autoloader or map. All referenced files were found. |
| `1` | A file is missing or the case of its path doesn't match. |
| `2` | Encore couldn't finish the check. For example, it couldn't read the ZIP, find a supported autoloader or resolve a required path. It still reports any missing files it found. |

## Configuration

There is none. Your autoloaders already tell Encore which files they expect to find.

Encore discovers Composer and [Mozart](https://github.com/coenjacobs/mozart) autoloaders and [Jetpack](https://github.com/Automattic/jetpack-autoloader) classmaps, even if you have several of them bundled with your plugin. If you've told Mozart to put your dependencies in `src/Dependencies/`, there's no need to tell Encore where you've put them as well.

Encore resolves relative paths and checks that the following files exist, right down to the case of each filename.

- Files required to initialise the autoloader, including `platform_check.php` if the loader requires it.
- Files registered through Composer's `autoload.files` setting.
- Files referenced by classmaps, including classes that are never loaded during plugin activation.

Encore checks both the standalone maps and the registrations in `composer/autoload_static.php`. It reads the generated PHP files without executing them. You don't need a WordPress installation, a network connection, a copy of the original project or even a `composer.json` file in your distribution.

## What can't Encore tell me?

A file that's missing from both the classmap and the ZIP file is a different story. If nothing references it, Encore has no way of knowing you meant to include it. A PSR-4 directory alone doesn't tell Encore which classes should be there.

- Encore understands generated paths using strings, concatenation, `__DIR__`, `dirname()`, `$vendorDir` and `$baseDir`. It can't evaluate arbitrary PHP or look outside the distribution.
- Symlinks inside the distribution are skipped. A symlink won't satisfy a file reference.
- The read limit is 16 MiB per file Encore needs to open, such as a classmap. It only checks for the presence of the files listed in that map.
- Paths must match exactly, even on a case-insensitive filesystem. Encore can suggest a different capitalisation for ASCII letters only.

## Working on Encore

See [Testing Encore](docs/testing.md) to set up a checkout and run the tests, or [Releasing Encore](docs/releases.md) to rehearse a release without publishing it.
