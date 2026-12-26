#!/bin/bash
# Pulls new commits from GitHub into this cPanel Git Version Control repository.
#
# The repository is checked out directly in the web root (/home/mahandev/public_html),
# so the fast-forward merge below IS the deployment: as soon as the working tree is
# updated the live site serves the new files. No separate copy step or cPanel
# "Deploy HEAD Commit" task is involved.
#
# cPanel >> Advanced >> Cron Jobs, every 5 minutes:
#
#   /bin/bash /home/mahandev/public_html/deploy/autopull.sh >/dev/null 2>&1
#
# The lock, the log and the last deployed commit live in the home directory, never
# inside the repository, so they cannot make the git working tree dirty.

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

# One run at a time: a pull may still be busy when the next tick fires.
if command -v flock >/dev/null 2>&1; then
    exec 9>"$HOME/.git-autopull.lock"
    flock -n 9 || exit 0
fi

GIT=$(find_bin git /usr/local/cpanel/3rdparty/bin/git /usr/local/bin/git /usr/bin/git /bin/git) || { log "git not found"; exit 1; }
export GIT_TERMINAL_PROMPT=0
cd "$REPO" || exit 1

if [ "$("$GIT" rev-parse --is-inside-work-tree 2>/dev/null)" != "true" ]; then
    log "not a git working tree: $REPO"
    exit 1
fi

BRANCH=$("$GIT" rev-parse --abbrev-ref HEAD 2>/dev/null)
if [ -z "$BRANCH" ] || [ "$BRANCH" = "HEAD" ]; then
    log "no branch checked out in $REPO"
    exit 1
fi

# 1) Anything new on GitHub?
FETCH_OUT=$("$GIT" fetch --quiet origin 2>&1) || { log "git fetch failed: $(printf '%s' "$FETCH_OUT" | tr '\n' ' ' | cut -c1-300)"; exit 1; }
LOCAL=$("$GIT" rev-parse HEAD 2>/dev/null)
REMOTE=$("$GIT" rev-parse "origin/$BRANCH" 2>/dev/null)
if [ -z "$REMOTE" ]; then
    log "origin/$BRANCH not found in $REPO"
    exit 1
fi
if [ "$LOCAL" = "$REMOTE" ]; then
    exit 0
fi

# 2) Heal leftovers in the working tree that would block the fast-forward merge:
#    - tracked files deleted from public_html (an old deploy cleanup deleted them);
#    - cPanel's generated blocks in .htaccess (PHP version handler, php ini
#      directives). They belong to the server: keep a copy, reset .htaccess to its
#      git version, and write the blocks back after the merge.
DELETED=$("$GIT" ls-files --deleted 2>/dev/null)
if [ -n "$DELETED" ]; then
    "$GIT" ls-files --deleted -z | while IFS= read -r -d '' f; do
        "$GIT" checkout -- "$f" 2>/dev/null
    done
    log "restored deleted files: $(printf '%s' "$DELETED" | tr '\n' ' ' | cut -c1-200)"
fi

HANDLER=
if [ -f "$REPO/.htaccess" ] && grep -q 'cPanel-generated' "$REPO/.htaccess" 2>/dev/null; then
    HANDLER=$(awk '
        /BEGIN cPanel-generated/ { inb = 1; buf = "" }
        inb { buf = buf $0 "\n" }
        /END cPanel-generated/ {
            if (inb && !(buf in seen)) { seen[buf] = 1; out = out buf }
            inb = 0
        }
        END { printf "%s", out }
    ' "$REPO/.htaccess")
    if [ -n "$HANDLER" ]; then
        "$GIT" checkout -- .htaccess 2>/dev/null
    fi
fi

# 3) Fast-forward to the new commits, the same as cPanel's "Update from Remote".
#    The working tree is the live site, so this is the deployment.
MERGE_OUT=$("$GIT" merge --ff-only --quiet "origin/$BRANCH" 2>&1)
MERGE_RC=$?

if [ -n "$HANDLER" ] && ! grep -q 'cPanel-generated' "$REPO/.htaccess" 2>/dev/null; then
    printf '\n%s\n' "$HANDLER" >> "$REPO/.htaccess"
fi

if [ "$MERGE_RC" -ne 0 ]; then
    DIRTY=$("$GIT" status --porcelain --untracked-files=no 2>/dev/null | tr '\n' ' ' | cut -c1-200)
    log "pull failed: $(printf '%s' "$MERGE_OUT" | tr '\n' ' ' | cut -c1-300) | modified files: $DIRTY"
    exit 1
fi

NEW=$("$GIT" rev-parse HEAD 2>/dev/null)
printf '%s\n' "$NEW" > "$STATE" 2>/dev/null
log "pulled $BRANCH ${NEW:0:7}"
