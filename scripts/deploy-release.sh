#!/usr/bin/env bash
set -euo pipefail

version="${1:?release version required}"
base="${2:?site base required}"
post_deploy="${3:?post-deploy command required}"
archive="${4:?uploaded archive name required}"
version_pattern='^[0-9]+\.[0-9]+\.[0-9]+$'
slug=penalis-guard

fail() {
  echo "ERROR: $*" >&2
  exit 1
}

[[ "$version" =~ $version_pattern ]] || fail 'Invalid release version.'
for path in "$base" "$post_deploy"; do
  [[ "$path" =~ ^/[A-Za-z0-9._/-]+$ && "$path" != *..* ]] || fail 'Invalid production path.'
done
[[ "$archive" =~ ^\.incoming-[0-9]+\.[0-9]+\.[0-9]+-[0-9]+-[0-9]+\.zip$ && "$archive" == ".incoming-${version}-"* ]] || fail 'Invalid upload filename.'

release_base="$base/releases/$slug"
current="$release_base/current"
mu_link="$base/public/wp-content/mu-plugins/$slug.php"
incoming="$release_base/$archive"
release="$release_base/$version"
[[ -d "$release_base" && ! -L "$release_base" ]] || fail 'Bootstrap the Penalis Guard release directory first.'
staging="$(mktemp -d "$release_base/.staging-${version}.XXXXXX")"

cleanup() {
  rm -f -- "$incoming"
  rm -rf -- "$staging"
}
trap cleanup EXIT

exec 9>"$release_base/.deploy.lock"
flock -w 30 9 || fail 'Another Penalis Guard deploy holds the lock.'

[[ -L "$mu_link" && -L "$current" ]] || fail 'Bootstrap the mu-plugins/penalis-guard.php and current symlinks first.'
mu_target="$(readlink -- "$mu_link")"
if [[ "$mu_target" != /* ]]; then
  mu_target="$(dirname -- "$mu_link")/$mu_target"
fi
[[ "$(realpath -ms -- "$mu_target")" == "$current/$slug.php" ]] || fail 'The mu-plugins/penalis-guard.php symlink must point to current/penalis-guard.php.'
previous="$(realpath -e -- "$current")" || fail 'The current release symlink is broken.'
[[ "$(dirname -- "$previous")" == "$release_base" && -f "$previous/$slug.php" ]] || fail 'The current release must be inside the Penalis Guard release directory.'

previous_version="${previous##*/}"
if [[ "$previous_version" =~ $version_pattern && "$previous_version" != "$version" && "$(printf '%s\n' "$previous_version" "$version" | sort -V | tail -n1)" == "$previous_version" ]]; then
  fail "Refusing to replace $previous_version with an older version ($version)."
fi

unzip -q "$incoming" -d "$staging"
candidate="$staging/$slug"
[[ -f "$candidate/$slug.php" && -f "$candidate/readme.txt" ]] || fail 'Incomplete Penalis Guard release archive.'
grep -Fqx " * Version:     $version" "$candidate/$slug.php" || grep -Fqx " * Version: $version" "$candidate/$slug.php" || fail 'The plugin header does not match the release version.'

if [[ -e "$release" || -L "$release" ]]; then
  [[ -d "$release" && ! -L "$release" ]] && diff -qr -- "$candidate" "$release" || fail 'The existing version differs from the release ZIP.'
else
  find "$candidate" -type d -exec chmod 755 {} +
  find "$candidate" -type f -exec chmod 644 {} +
  mv -T -- "$candidate" "$release"
fi

point_current_at() {
  ln -s -- "$1" "$staging/current.next"
  mv -Tf -- "$staging/current.next" "$current"
}

if [[ "$previous" != "$release" ]]; then
  point_current_at "$release"
fi

health_check() {
  local http_code
  http_code="$(curl -sS -o /dev/null -w '%{http_code}' --max-time 15 \
    -H 'Cache-Control: no-cache' "https://penalis.com/?penalis_guard_release=${version}")" || return 1
  echo "Health check: / => $http_code"
  [[ "$http_code" == 200 ]]
}

if ! sudo -n -- "$post_deploy" || ! health_check; then
  if [[ "$previous" != "$release" ]]; then
    point_current_at "$previous"
    sudo -n -- "$post_deploy" || echo 'ERROR: Post-deploy hook failed during rollback.' >&2
    echo "Restored the previous Penalis Guard release ($previous_version)." >&2
  fi
  fail 'Production verification failed.'
fi

# Retain the five newest version directories. Seed snapshots and the active release are preserved.
mapfile -t old_releases < <(find "$release_base" -mindepth 1 -maxdepth 1 -type d -printf '%f\n' | grep -E "$version_pattern" | sort -Vr | tail -n +6)
for old_version in "${old_releases[@]}"; do
  if [[ "$old_version" != "$version" ]]; then
    rm -rf -- "$release_base/$old_version"
  fi
done

echo "Deployed $slug v$version successfully."
