#!/usr/bin/env bash
set -euo pipefail

: "${HOSTINGER_HOST:?}" "${HOSTINGER_PORT:?}" "${HOSTINGER_USER:?}" "${HOSTINGER_WEB_ROOT:?}"
: "${HOSTINGER_SSH_KEY:?}" "${HOSTINGER_KNOWN_HOSTS:?}"
[[ "$HOSTINGER_HOST" =~ ^[a-zA-Z0-9.][a-zA-Z0-9.-]*$ ]]
[[ "$HOSTINGER_PORT" =~ ^[0-9]+$ ]]
[[ "$HOSTINGER_USER" =~ ^[a-zA-Z0-9_][a-zA-Z0-9_-]*$ ]]
[[ "$HOSTINGER_WEB_ROOT" =~ ^(/[a-zA-Z0-9_.-]+)+/public_html$ && "$HOSTINGER_WEB_ROOT" != *'/../'* && "$HOSTINGER_WEB_ROOT" != *'/./'* ]]
[[ -s dist/index.html ]]

umask 077
ssh_dir=$(mktemp -d)
trap 'rm -rf -- "$ssh_dir"' EXIT
printf '%s\n' "$HOSTINGER_SSH_KEY" > "$ssh_dir/key"
printf '%s\n' "$HOSTINGER_KNOWN_HOSTS" > "$ssh_dir/known_hosts"
target="$HOSTINGER_USER@$HOSTINGER_HOST"
options=(-p "$HOSTINGER_PORT" -i "$ssh_dir/key" -o "UserKnownHostsFile=$ssh_dir/known_hosts" -o StrictHostKeyChecking=yes -o IdentitiesOnly=yes -o BatchMode=yes -o ConnectTimeout=15)

# Deletion is allowed only in a dedicated, previously initialized portfolio root.
ssh "${options[@]}" "$target" sh -s -- "$HOSTINGER_WEB_ROOT" <<'REMOTE'
set -eu
root=$1
if [ ! -d "$root" ] || [ -L "$root" ] || [ "$(cd "$root" && pwd -P)" != "$root" ]; then
  echo 'The configured public_html directory must exist and use its physical path.' >&2
  exit 1
fi
if [ ! -f "$root/.manzoor-portfolio" ] && [ -n "$(find "$root" -mindepth 1 -maxdepth 1 ! -name .well-known -print -quit)" ]; then
  echo 'The configured web root already contains files and is not marked as the Manzoor portfolio.' >&2
  exit 1
fi
command -v rsync >/dev/null
touch "$root/.manzoor-portfolio"
REMOTE

printf '%s\n' 'Manzoor portfolio' > dist/.manzoor-portfolio
# Physical paths and SSH arguments were validated above. Preserve Hostinger verification files.
rsync -rltz --delay-updates --delete-delay --exclude='/.well-known/' \
  -e "ssh -p $HOSTINGER_PORT -i $ssh_dir/key -o UserKnownHostsFile=$ssh_dir/known_hosts -o StrictHostKeyChecking=yes -o IdentitiesOnly=yes -o BatchMode=yes" \
  dist/ "$target:$HOSTINGER_WEB_ROOT/"
