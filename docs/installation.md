# Installing Encore

> Encore 0.1.0 hasn't been published yet. To try it today, [build the Docker image](docker.md) or [run Encore from a checkout](testing.md). The installation commands below are for the planned release.

We recommend keeping Encore separate from your plugin. That way, you don't have to worry about the two projects requiring different versions of the same dependency.

## Docker

Docker takes care of PHP and its extensions for you. From the directory containing your ZIP, run the following command.

```sh
docker run --rm -v "$PWD:/project:ro" coenjacobs/encore:0.1.0 check my-plugin.zip
```

See [Docker](docker.md) for directory checks, registries and tags.

## PHAR

For the PHAR and Composer you'll need PHP 8.2 or later in the 8.x series with the ZIP extension enabled. The PHAR bundles Encore's PHP dependencies.

Download `encore.phar` and its checksum from the same GitHub release. Check the download before running it.

```sh
release=https://github.com/coenjacobs/encore/releases/download/0.1.0
curl -fLO "$release/encore.phar"
curl -fLO "$release/encore.phar.sha256"
sha256sum -c encore.phar.sha256
php encore.phar check my-plugin.zip
```

If you use [Phive](https://phar.io/), the planned PHAR has no separate GPG signature. Only accept an unsigned download if you trust the source.

```sh
phive install coenjacobs/encore --force-accept-unsigned
./tools/encore check my-plugin.zip
```

## Composer

To install Encore globally, run the following commands. The second one tells you which directory to add to your `PATH` if your shell can't find `encore`.

```sh
composer global require coenjacobs/encore
composer global config bin-dir --absolute
encore check my-plugin.zip
```

You can also install Encore as a development dependency in a project you trust.

```sh
composer require --dev coenjacobs/encore
vendor/bin/encore check my-plugin.zip
```

There's a distinction worth making here. Encore reads the autoloaders in the distribution without running them. But the local `vendor/bin/encore` loads the installing project's Composer autoloader at startup, including any code registered through `autoload.files`. Use a separate installation if you want to avoid running project code.
