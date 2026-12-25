# Testing Encore

From a fresh checkout with Docker and Compose installed, run the following commands. You won't need PHP or Composer on your machine.

```sh
docker compose build builder
docker compose run --rm builder composer install
docker compose run --rm builder bin/encore check tests/Fixtures/PlatformRestored
docker compose run --rm builder composer test
```

The `builder` service includes Xdebug and mounts your checkout at `/encore`. The mount hides the image's dependencies, so run `composer install` as shown above to populate `vendor/` and repeat it whenever the lock file changes. Both Compose services default to PHP 8.5.

The sample check should print `All referenced files were found.` The integration tests run the CLI on the directories in [tests/Fixtures](../tests/Fixtures) and on ZIPs built from those same files. No plugin downloads are needed.

To run a single check, replace `test` in the last command with one of these scripts.

| Script | Checks |
| --- | --- |
| `test:lint` | Composer validation, PSR-12 and PHP 8.2–8.5 compatibility |
| `test:unit` | Unit tests |
| `test:integration` | Integration tests |
| `test:phpunit` | Both PHPUnit suites |
| `test:phpstan` | PHPStan level 8 with deprecation rules |
| `test:phpmd` | PHPMD |

GitHub Actions runs unit tests on PHP 8.2 through 8.5, integration tests on 8.2 and 8.5, and the remaining checks on 8.5. To reproduce a job, build `actions-tester` with the desired PHP version. This service runs the files copied into the image without Xdebug. Rebuild after editing the checkout.

```sh
PHP_VERSION=8.2 docker compose build actions-tester
docker compose run --rm actions-tester composer test:unit
```
