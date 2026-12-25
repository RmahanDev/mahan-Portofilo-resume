#!/bin/bash
# Copies the runtime files of this repository into the public web root.
# cPanel runs it from the "Deploy HEAD Commit" button (see cpanel.yml):
#
#   /bin/bash deploy/deploy.sh /home/USER/public_html/
#
# Compared with a plain "cp -R *":
#   - .htaccess (a dotfile, which * never matches) is deployed too;
#   - files deleted from the repository are deleted from public_html;
#   - server-only files that are not in git (config/config.php, uploads/*,
#     .well-known, cgi-bin, error logs, PHP settings) are left alone;
#   - development files (.claude, .idea, graphify-out, audit, deploy, docs,
#     cpanel.yml) are never copied;
#   - the "cPanel-generated handler" block that cPanel may keep in the live
#     .htaccess is kept after the repository's .htaccess replaces it.
set -u

DEST=${1:-}
DEST=${DEST%/}
if [ -z "$DEST" ] || [ ! -d "$DEST" ]; then
    echo "usage: deploy.sh /home/USER/public_html/" >&2
    exit 2
fi
SRC=$(cd "$(dirname "$0")/.." && pwd) || exit 1

RSYNC=$(command -v rsync 2>/dev/null)
[ -n "$RSYNC" ] || RSYNC=/usr/bin/rsync
[ -x "$RSYNC" ] || { echo "deploy: rsync not found" >&2; exit 1; }

# Read cPanel's PHP-handler block (if any) from the live .htaccess before it is replaced.
HANDLER=
if [ -f "$DEST/.htaccess" ] && grep -q 'BEGIN cPanel-generated handler' "$DEST/.htaccess" 2>/dev/null; then
    HANDLER=$(sed -n '/# php -- BEGIN cPanel-generated handler/,/# php -- END cPanel-generated handler/p' "$DEST/.htaccess")
fi

"$RSYNC" -a --delete \
    --exclude='/.git/' \
    --exclude='/.claude/' \
    --exclude='/.idea/' \
    --exclude='/.gitignore' \
    --exclude='/graphify-out/' \
    --exclude='/audit/' \
    --exclude='/deploy/' \
    --exclude='/CLAUDE.md' \
    --exclude='/INSTALL.md' \
    --exclude='/README.md' \
    --exclude='/cpanel.yml' \
    --exclude='/.DS_Store' \
    --exclude='/config/config.php' \
    --include='/uploads/.htaccess' \
    --include='/uploads/.gitkeep' \
    --exclude='/uploads/*' \
    --exclude='/.well-known/' \
    --exclude='/cgi-bin/' \
    --exclude='/.ftpquota' \
    --exclude='/error_log' \
    --exclude='/.user.ini' \
    --exclude='/php.ini' \
    "$SRC/" "$DEST/" || exit 1

if [ -n "$HANDLER" ]; then
    printf '\n%s\n' "$HANDLER" >> "$DEST/.htaccess"
fi

# Development files that older deploys (cp -R *) copied into public_html.
rm -rf "$DEST/graphify-out" "$DEST/audit" "$DEST/CLAUDE.md" "$DEST/INSTALL.md" "$DEST/README.md" "$DEST/cpanel.yml"
