# Running Encore with Docker

## Try it from a checkout

Until the first release, build the image from the root of your Encore checkout. Docker prints the image ID, which we'll save in `image`.

```sh
image=$(docker build --quiet --target application .)
docker run --rm "$image" --version
docker run --rm -v "$PWD:/project:ro" "$image" check tests/Fixtures/PlatformRestored
```

You should see `Encore dev-main` followed by `All referenced files were found.` Try replacing `PlatformRestored` with `Jetpack` to see what happens when two classes point to the same missing file.

Now change to the directory containing your plugin builds. You can check either the ZIP or the unpacked plugin.

```sh
docker run --rm -v "$PWD:/project:ro" "$image" check my-plugin.zip
docker run --rm -v "$PWD:/project:ro" "$image" check build/my-plugin/
```

The container runs Encore in `/project`. The mount makes your current directory available there read-only. Pass the path as it appears inside the container.

## Registries and tags

The first release is planned for Docker Hub and GitHub Container Registry, each with images for `linux/amd64`, `linux/arm64` and `linux/arm/v7`. After publication, use either image name in place of `"$image"` above.

```sh
docker pull coenjacobs/encore:0.1.0
docker pull ghcr.io/coenjacobs/encore:0.1.0
```

- Use a full release tag like `0.1.0` to pick a particular version.
- `latest` follows the highest stable version. Similarly, `0` follows the highest stable 0.x release and `0.1` the highest stable 0.1.x release. Pre-releases get their full tag only.
- Once publishing is enabled, `dev` follows successful builds of the current tip of `main`.

For local development with Composer and Xdebug, see [Testing Encore](testing.md).
