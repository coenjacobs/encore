# Encore

Checks whether the files your autoloaders expect to find actually made it into your WordPress plugin. Give Encore the ZIP file you're about to distribute and it'll tell you which files are missing and where they're referenced.

> Encore is in development. The installation instructions and examples below are for the planned first release.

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

  Missing file: tests/Stubs/WpCli.php
  Referenced by: vendor/composer/autoload_classmap.php:42
  Class: WP_CLI
```

In this case, add `/tests/` to Composer's `autoload.exclude-from-classmap` setting and regenerate the autoloader before building the ZIP file.

## Installation

You can install Encore as a global dependency with Composer.

```sh
composer global require coenjacobs/encore
```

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

Encore returns a non-zero exit code if it finds a broken file reference, so you can use it to stop a release from being published. If Encore can't find a supported autoloader, it'll tell you that nothing was checked.

## Configuration

There is none. Your autoloaders already tell Encore which files they expect to find.

Encore discovers Composer and [Mozart](https://github.com/coenjacobs/mozart) autoloaders and [Jetpack](https://github.com/Automattic/jetpack-autoloader) classmaps, even if you have several of them bundled with your plugin. If you've told Mozart to put your dependencies in `src/Dependencies/`, there's no need to tell Encore where you've put them as well.

Encore resolves relative paths and checks that the following files exist, right down to the case of each filename.

- Files required to initialise the autoloader.
- Files registered through Composer's `autoload.files` setting.
- Files referenced by classmaps, including classes that are never loaded during plugin activation.

Encore reads the generated PHP files without executing them. You don't need a WordPress installation, a copy of the original project or even a `composer.json` file in your distribution.

A file that's missing from both the classmap and the ZIP file is a different story. If nothing references it, Encore has no way of knowing you meant to include it.
