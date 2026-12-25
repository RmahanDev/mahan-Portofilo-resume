#!/bin/bash
# Pulls new commits from GitHub into this cPanel Git Version Control repository
# and runs the deploy tasks from cpanel.yml, the same thing "Update from Remote"
# followed by "Deploy HEAD Commit" does.
#
# Add it as a cPanel cron job (cPanel >> Advanced >> Cron Jobs), every 5 minutes:
#
#   /bin/bash /home/USER/repositories/REPO/deploy/autopull.sh >/dev/null 2>&1
#
# The lock, the log and the last deployed commit live in the home directory,
# never inside the repository: cPanel refuses to deploy a repository whose
# working tree has modified or untracked files.

REPO="$(cd "$(dirname "$0")/.." && pwd)" || exit 1
LOG="$HOME/.git-autopull.log"
STATE="$HOME/.git-autopull.deployed"

log() { printf '%s %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" >> "$LOG" 2>/dev/null; }

find_bin() {
    local name="$1" p
    shift
    p=$(command -v "$name" 2>/dev/null)
    if [ -n "$p" ]; then printf '%s\n' "$p"; return 0; fi
    for p in "$@"; do
        if [ -x "$p" ]; then printf '%s\n' "$p"; return 0; fi
    done
    return 1
}

# One run at a time: a deployment may still be running when the next tick fires.
if command -v flock >/dev/null 2>&1; then
    exec 9>"$HOME/.git-autopull.lock"
    flock -n 9 || exit 0
fi

GIT=$(find_bin git /usr/local/cpanel/3rdparty/bin/git /usr/bin/git /bin/git) || { log "git not found"; exit 1; }
cd "$REPO" || exit 1

BRANCH=$("$GIT" rev-parse --abbrev-ref HEAD 2>/dev/null)
if [ -z "$BRANCH" ] || [ "$BRANCH" = "HEAD" ]; then
    log "no branch checked out in $REPO"
    exit 1
fi

# 1) Pull, fast-forward only (same as cPanel's "Update from Remote").
"$GIT" fetch --quiet origin || { log "git fetch failed"; exit 1; }
LOCAL=$("$GIT" rev-parse HEAD 2>/dev/null)
REMOTE=$("$GIT" rev-parse "origin/$BRANCH" 2>/dev/null)
if [ -n "$REMOTE" ] && [ "$LOCAL" != "$REMOTE" ]; then
    if ! "$GIT" merge --ff-only --quiet "origin/$BRANCH"; then
        log "pull failed: origin/$BRANCH cannot be fast-forwarded (local changes in $REPO or rewritten history)"
        exit 1
    fi
    LOCAL=$("$GIT" rev-parse HEAD 2>/dev/null)
    log "pulled $BRANCH ${LOCAL:0:7}"
fi

# 2) Deploy whenever HEAD differs from the last deployed commit. This also retries
#    a deploy request that failed on an earlier run.
HEAD_SHA=$("$GIT" rev-parse HEAD 2>/dev/null)
if [ -z "$HEAD_SHA" ] || [ "$HEAD_SHA" = "$(cat "$STATE" 2>/dev/null)" ]; then
    exit 0
fi

UAPI=$(find_bin uapi /usr/local/cpanel/bin/uapi /usr/bin/uapi) || { log "pulled ${HEAD_SHA:0:7} but uapi was not found; deploy skipped"; exit 1; }

# uapi can exit 0 even when the API call failed, so an explicit "status: 0"
# (text or JSON) in its answer counts as a failure too.
UAPI_OUT=$("$UAPI" VersionControlDeployment create repository_root="$REPO" 2>&1)
UAPI_RC=$?
if [ "$UAPI_RC" -eq 0 ] && ! printf '%s\n' "$UAPI_OUT" | grep -Eq 'status"?[[:space:]]*:[[:space:]]*0([^0-9]|$)'; then
    printf '%s\n' "$HEAD_SHA" > "$STATE" 2>/dev/null
    log "deploy requested for $BRANCH ${HEAD_SHA:0:7}"
else
    log "deploy request failed for $BRANCH ${HEAD_SHA:0:7} (exit $UAPI_RC): $(printf '%s' "$UAPI_OUT" | tr '\n' ' ' | cut -c1-300)"
    exit 1
fi
