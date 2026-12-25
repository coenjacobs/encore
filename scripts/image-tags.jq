# Slurp every page of the GitHub releases API. Compare numeric components,
# independently for latest, the major line and the minor line.
def stable:
    select(.prerelease == false)
    | .tag_name | select(test("^v?[0-9]+\\.[0-9]+\\.[0-9]+$"))
    | ltrimstr("v") | split(".") | map(tonumber);

add | map(select(.draft == false)) as $published
| ($published | map(select(.tag_name == $tag)) | first) as $release
| if $release == null then error("Expected a published release for " + $tag)
  elif ($tag | test("^v?[0-9]+\\.[0-9]+\\.[0-9]+(-[a-zA-Z0-9.-]+)?$") | not)
  then error("Invalid release tag")
  else
    $tag,
    (($release | stable) as $version
     | range(0; 3) as $length
     | $version[:$length] as $prefix
     | select(($published | map(stable | select(.[:$length] == $prefix)) | max) == $version)
     | if $length == 0 then "latest" else $prefix | join(".") end)
  end
