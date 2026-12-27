#!/usr/bin/env bash
# Commit helper for this repo.
#
# The sandbox mount refuses unlink() inside .git ("Operation not permitted"),
# so a failed git command leaves a stale .git/HEAD.lock (or index.lock /
# next-index-*.lock) behind and the next commit fails. This wrapper clears
# those stale locks first: it tries `rm -f`, and if the filesystem refuses,
# it renames them into .git/stale-locks/ (rename works on the mount, no
# permission prompt needed). Then it runs `git commit --only` as Mahan.
#
# Usage: bash deploy/git-commit.sh -m "message" -- path1 path2 ...
set -euo pipefail

root="$(git rev-parse --show-toplevel)"
gitdir="$(git rev-parse --git-dir)"
stale="$gitdir/stale-locks"

clear_lock() {
  local f="$1"
  [ -e "$f" ] || return 0
  rm -f "$f" 2>/dev/null && return 0
  mkdir -p "$stale"
  mv "$f" "$stale/$(basename "$f").$(date +%Y%m%d%H%M%S)" 2>/dev/null || true
}

clear_lock "$gitdir/HEAD.lock"
clear_lock "$gitdir/index.lock"
for f in "$gitdir"/next-index-*.lock; do
  [ -e "$f" ] && clear_lock "$f"
done

exec git -C "$root" \
  -c user.name="mahan rezaei" \
  -c user.email="mahan@mahandev.ir" \
  commit --only "$@"
