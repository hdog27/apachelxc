#!/bin/sh
# Restore only the five documented assets. Never overwrite a different file.
set -eu
cd "$(dirname "$0")/.."
if [ "$#" -ne 1 ]; then
  echo "Usage: sh scripts/restore-media.sh /absolute/path/to/recovered/webroot  OR  --from-live" >&2
  exit 2
fi
case "$1" in
  /*|--from-live) ;;
  *) echo "Use an absolute path to the recovered web root." >&2; exit 2 ;;
esac
tmp=
trap 'if [ -n "$tmp" ]; then rm -f -- "$tmp"; fi' EXIT
while read -r digest path; do
  case "$path" in
    images/liquid-glass-test-bg.jpg|media/samba-root.mp4|media/cloudfoxable-enumeration.mp4|media/php-remediation-terminal.mp4|media/php-remediation-terminal.jpg) ;;
    *) echo "Unexpected media path" >&2; exit 1 ;;
  esac
  if [ -e "$path" ] || [ -L "$path" ]; then
    printf '%s  %s\n' "$digest" "$path" | sha256sum -c -
    continue
  fi
  mkdir -p "$(dirname "$path")"
  tmp=$(mktemp "$path.XXXXXX")
  if [ "$1" = --from-live ]; then
    curl --fail --silent --show-error --max-time 120 --output "$tmp" "https://hmax.space/$path"
  else
    cp "$1/$path" "$tmp"
  fi
  printf '%s  %s\n' "$digest" "$tmp" | sha256sum -c - >/dev/null
  chmod 0644 "$tmp"
  ln "$tmp" "$path"
  rm -f "$tmp"
  tmp=
  echo "Restored $path"
done < scripts/media.sha256
sha256sum -c scripts/media.sha256
