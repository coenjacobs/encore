#!/usr/bin/env bash
# Build and test one committed revision without publishing or creating tags.
set -euo pipefail
cd "$(dirname "$0")/.."
version=${1:?Usage: scripts/rehearse.sh VERSION}
revision=$(git rev-parse HEAD)
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
mkdir "$work"/{context,runtime,project,global,fixtures}

git archive "$revision" | tar -xf - -C "$work/context"
git archive --format=zip --prefix=encore/ "$revision" > "$work/encore.zip"
for file in Dockerfile composer.lock; do
    git show "$revision:$file" > "$work/context/$file"
done
docker build --target application --build-arg "COMPOSER_ROOT_VERSION=$version" \
    --iidfile "$work/image" "$work/context"
image=$(cat "$work/image")
docker run --rm --network none --entrypoint tar "$image" -C /encore -cf - . | tar -xf - -C "$work/runtime"

# Match the bind mount owner on both rootless and conventional Docker.
owner=$(docker run --rm --network none -v "$work:/work:ro" --entrypoint stat composer:2.9.5 -c %u:%g /work)
docker run --rm --network none --user "$owner" -v "$work:/work" -w /work \
    -v "$PWD/scripts:/scripts:ro" -e COMPOSER_HOME=/work/global -e COMPOSER_MIRROR_PATH_REPOS=1 \
    composer:2.9.5 sh -eu -c '
        php -d phar.readonly=0 /scripts/package.php "$1"
        sha256sum encore.phar > encore.phar.sha256
        sha256sum -c encore.phar.sha256
        cp composer.json project/
        cp composer.json global/
        composer --quiet --working-dir=project require --no-interaction --no-audit "coenjacobs/encore:$1"
        composer --quiet global require --no-interaction --no-audit "coenjacobs/encore:$1"
    ' sh "$version"

fixtures="$revision:tests/Fixtures"
git archive --format=zip "$fixtures/PlatformRestored" > "$work/fixtures/clean.zip"
git archive --format=zip "$fixtures/Jetpack" > "$work/fixtures/broken.zip"
git archive "$fixtures" Jetpack Incomplete | tar -xf - -C "$work/fixtures"

check() {
    local expected=$1 status=0
    shift
    "${run[@]}" "$@" || status=$?
    if [[ $status != "$expected" ]]; then
        echo "Expected exit $expected, got $status for $*" >&2
        exit 1
    fi
}

docker_run=(docker run --rm --network none -v "$work/fixtures:/project:ro")
for binary in project/vendor/bin/encore global/vendor/bin/encore encore.phar docker; do
    echo "Testing $binary"
    if [[ $binary == docker ]]; then
        run=("${docker_run[@]}" "$image")
    else
        mount=${binary%%/*}
        run=("${docker_run[@]}" -v "$work/$mount:/work/$mount:ro" -w /project
             --entrypoint "/work/$binary" composer:2.9.5)
    fi
    {
        check 0 --version
        check 0 check clean.zip
        check 1 check broken.zip > "$work/broken"
        check 1 check Jetpack | diff -u "$work/broken" -
        cat "$work/broken"
        check 2 check Incomplete
    } > "$work/report"
    grep -Fx "Encore $version" "$work/report"
    grep -Fx 'All referenced files were found.' "$work/report"
    grep -F 'Missing file: tests/Stubs/WpCli.php' "$work/report"
    grep -F 'Could not resolve required file path' "$work/report"
    if [[ ! -f $work/expected ]]; then cp "$work/report" "$work/expected"; fi
    diff -u "$work/expected" "$work/report"
done

mkdir -p build
cp "$work"/encore.phar{,.sha256} build/
echo "Verified $version from $revision ($image)"
