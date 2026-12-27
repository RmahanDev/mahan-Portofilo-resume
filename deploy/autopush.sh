#!/bin/bash
# Auto-push for commits made from the Claude sandbox / scheduled tasks.
#
# The sandbox is a Linux VM: it shares this repo folder (and its .git) with the
# Mac, so a commit made there lands on the Mac's local main, but the sandbox has
# no GitHub credentials and scheduled runs block the push. This script runs ON
# THE MAC, as a LaunchAgent (deploy/com.mahan.autopush.plist), using the Mac's
# own stored GitHub credentials, and pushes main whenever a new commit appears.
#
# Install once (Terminal, on the Mac):
#   cp ~/Documents/GitHub/mahan-Portofilo-resume/deploy/com.mahan.autopush.plist ~/Library/LaunchAgents/
#   launchctl load ~/Library/LaunchAgents/com.mahan.autopush.plist
# Log: /tmp/mahan-autopush.log
#
# Never force-pushes: if the remote has diverged, the push is rejected and the
# failure is logged for a human (the next commit's rebase fixes it).

REPO="/Users/mahan/Documents/GitHub/mahan-Portofilo-resume"
LOG="/tmp/mahan-autopush.log"
LOCK="/tmp/mahan-autopush.lock"

export PATH="/opt/homebrew/bin:/usr/local/bin:/usr/bin:/bin:/usr/sbin:/sbin"
export GIT_TERMINAL_PROMPT=0

log() { printf '%s %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" >> "$LOG" 2>/dev/null; }

cd "$REPO" || exit 1

# One run at a time (macOS has no flock by default).
if ! mkdir "$LOCK" 2>/dev/null; then exit 0; fi
trap 'rmdir "$LOCK" 2>/dev/null' EXIT

GIT=$(command -v git 2>/dev/null || echo /usr/bin/git)

OUT=$("$GIT" push origin main 2>&1)
RC=$?
if [ $RC -ne 0 ]; then
    log "push failed: $(printf '%s' "$OUT" | tr '\n' ' ' | cut -c1-300)"
elif printf '%s' "$OUT" | grep -q 'Everything up-to-date'; then
    : # nothing to push; stay quiet
else
    log "pushed $(printf '%s' "$OUT" | tr '\n' ' ' | cut -c1-200)"
fi
