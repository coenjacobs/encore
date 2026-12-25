#!/usr/bin/env bash
set -euo pipefail

expect_tags() {
    local actual
    actual=$(jq -ser --arg tag "$1" -f "$(dirname "$0")/image-tags.jq" <<'JSON'
[
  {"tag_name":"3.0.0","draft":true,"prerelease":false},
  {"tag_name":"2.2.0","draft":false,"prerelease":true},
  {"tag_name":"2.1.0-beta.1","draft":false,"prerelease":false},
  {"tag_name":"v2.0.0","draft":false,"prerelease":false}
]
[
  {"tag_name":"1.10.0","draft":false,"prerelease":false},
  {"tag_name":"1.9.10","draft":false,"prerelease":false},
  {"tag_name":"1.9.9","draft":false,"prerelease":false}
]
JSON
    ) || return 1
    [[ $actual == "$2" ]] || { echo "Unexpected tags for $1: $actual" >&2; return 1; }
}

expect_tags v2.0.0 $'v2.0.0\nlatest\n2\n2.0'
expect_tags 1.10.0 $'1.10.0\n1\n1.10'
expect_tags 1.9.10 $'1.9.10\n1.9'
expect_tags 1.9.9 1.9.9
expect_tags 2.2.0 2.2.0
expect_tags 2.1.0-beta.1 2.1.0-beta.1
if expect_tags 3.0.0 3.0.0 2>/dev/null; then exit 1; fi
