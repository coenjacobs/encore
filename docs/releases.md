# Releasing Encore

> **0.1.0 is a rehearsal only.** Leave `ENCORE_PUBLISH` unset, create no tags or releases and stop after the rehearsal.

## Rehearse without publishing

Start with a clean checkout of the commit you want to test. You'll need Bash, Git, tar, jq and Docker with BuildKit. The initial image build may need to download dependencies.

```sh
git status --short
git rev-parse HEAD
scripts/test-image-tags.sh
scripts/rehearse.sh 0.1.0
```

The first script tests which image tags a release would get. The [rehearsal](../scripts/rehearse.sh) exports `HEAD`, builds the native Docker image and packages its production dependencies in a PHAR. It installs the exported ZIP in a fresh Composer project and a fresh global Composer home using a local package repository.

The script runs the following checks offline through both Composer installs, the PHAR and Docker. It compares output and exit codes, then prints the verified version, commit and image ID. It leaves `build/encore.phar` and `build/encore.phar.sha256` for you to try.

| Command | Exit | Expected result for 0.1.0 |
|---|---|---|
| `--version` | 0 | `Encore 0.1.0` |
| `check clean.zip` | 0 | `All referenced files were found.` |
| `check broken.zip` | 1 | One missing `tests/Stubs/WpCli.php`, both Jetpack map locations and both classes |
| `check Jetpack` | 1 | Same output as the broken ZIP |
| `check Incomplete` | 2 | A missing file and `Could not resolve required file path` |

To check the builds for all three architectures, run [Rehearse release](../.github/workflows/rehearse.yml) in GitHub Actions on the chosen ref with `version` set to `0.1.0`. It repeats the checks and builds for `linux/amd64`, `linux/arm64` and `linux/arm/v7` with cache-only output and `push: false`. Only the native image runs the CLI tests. Record the commit and workflow result. This rehearsal doesn't test live downloads or Phive.

## One-time setup for future publication

Only do this once publication has been approved. The repository variable `ENCORE_PUBLISH` controls the [publishing workflow](../.github/workflows/release.yml) only. It doesn't prevent a GitHub release from becoming public or Packagist from indexing a pushed tag.

- Submit `https://github.com/coenjacobs/encore` to Packagist as `coenjacobs/encore`. Enable GitHub auto-updates and check that Packagist receives updates.
- Prepare the public Docker Hub repository `coenjacobs/encore`. Set the Actions secrets `DOCKER_USERNAME` and `DOCKER_PASSWORD` to the publishing account and its write token.
- Allow the workflow's `GITHUB_TOKEN` to write repository contents and packages. Give the repository access to `ghcr.io/coenjacobs/encore` if it already exists. Check package visibility after the first push and make it public for anonymous pulls.

## Publish a future release

1. Choose a version such as `1.2.3`. Check that [Lint, test and analyse](../.github/workflows/main.yml) passed for the intended commit. Rehearse that version and commit as above.
2. When ready to publish, set the Actions **repository variable** `ENCORE_PUBLISH` to `true`. This also enables `dev` images after successful push builds of the current tip of `main`. Pull requests don't trigger publication.
3. Tag the verified commit with the exact version, push the tag and publish a GitHub release for it. Mark pre-releases as such. Publishing the release triggers **Publish Encore or rebuild release images**. Pushing a tag alone won't start that workflow.
4. Watch the run. It repeats the rehearsal, pushes both registries' [image tags](docker.md#registries-and-tags) and checks their manifests. It then uploads `encore.phar` and `encore.phar.sha256` and appends Docker instructions to the release notes. Check Packagist separately for the tagged version.

## Verify the published packages

From the release checkout, prepare the same inputs in a temporary directory.

```sh
fixtures=$(mktemp -d)
git archive --format=zip HEAD:tests/Fixtures/PlatformRestored > "$fixtures/clean.zip"
git archive --format=zip HEAD:tests/Fixtures/Jetpack > "$fixtures/broken.zip"
git archive HEAD:tests/Fixtures Jetpack Incomplete | tar -xf - -C "$fixtures"
cd "$fixtures"
```

Repeat the table above in clean environments using the [installation instructions](installation.md) with the actual release version. Compare output and exit codes across global and project Composer installs, the checksum-verified download, a fresh Phive install and both registry images. Check that the release notes list both images and that anonymous pulls work.

Inspect both manifests for all three Linux platforms. Substitute the release tag for `1.2.3`.

```sh
docker buildx imagetools inspect coenjacobs/encore:1.2.3
docker buildx imagetools inspect ghcr.io/coenjacobs/encore:1.2.3
```

## Rebuild or recover

To rebuild images, run **Publish Encore or rebuild release images** manually from `main`. Set `release_tag` to the tag of an existing published release. With `ENCORE_PUBLISH` set to `true`, this workflow **pushes images** to both registries. It recalculates the aliases from published releases, so rebuilding an older version won't move `latest` backwards. It leaves the PHAR and release notes alone.

If the original release run failed while attaching assets or updating the notes, fix the cause and re-run that release run. It replaces existing assets and uses the `<!-- encore-images -->` marker to avoid adding the Docker instructions twice.
