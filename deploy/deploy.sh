#!/bin/bash
# Copies the runtime files of this repository into the public web root.
# cPanel runs it from the "Deploy HEAD Commit" button, or from deploy/autopull.sh,
# through cpanel.yml:
#
#   /bin/bash deploy/deploy.sh /home/USER/public_html/
#
# Compared with a plain "cp -R *":
#   - .htaccess (a dotfile, which * never matches) is copied too, and the
#     cPanel-generated blocks that cPanel keeps in the live .htaccess (PHP
#     version handler, PHP ini directives) are written back after it;
#   - development files (.claude, .idea, .git, graphify-out, audit, deploy,
#     docs, cpanel.yml) are never copied, and the copies that an older
#     "cp -R *" deploy left behind are removed;
#   - nothing is deleted only because it is missing from the repository, so
#     hand-placed files (search-console verification files, the old Projects
#     and Blogs folders) stay put; files removed from the repo must be deleted by hand;
#   - server-only data (config/config.php, uploads/*) is never touched.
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

# Read cPanel's own blocks from the live .htaccess before the repository copy replaces it.
HANDLER=
if [ -f "$DEST/.htaccess" ] \
   && grep -q 'BEGIN cPanel-generated' "$DEST/.htaccess" \
   && grep -q 'END cPanel-generated' "$DEST/.htaccess"; then
    HANDLER=$(sed -n '/BEGIN cPanel-generated/,/END cPanel-generated/p' "$DEST/.htaccess")
fi

"$RSYNC" -a \
    --exclude='/.git/' \
    --exclude='/.claude/' \
    --exclude='/.idea/' \
    --exclude='/.gitignore' \
    --exclude='/.DS_Store' \
    --exclude='/graphify-out/' \
    --exclude='/audit/' \
    --exclude='/deploy/' \
    --exclude='/CLAUDE.md' \
    --exclude='/INSTALL.md' \
    --exclude='/README.md' \
    --exclude='/cpanel.yml' \
    --exclude='/config/config.php' \
    --include='/uploads/.htaccess' \
    --include='/uploads/.gitkeep' \
    --exclude='/uploads/*' \
    "$SRC/" "$DEST/" || exit 1

if [ -n "$HANDLER" ]; then
    printf '\n%s\n' "$HANDLER" >> "$DEST/.htaccess"
fi

# Development files that the old "cp -R *" deploy copied into public_html.
rm -rf "$DEST/graphify-out" "$DEST/audit" "$DEST/CLAUDE.md" "$DEST/INSTALL.md" "$DEST/README.md" "$DEST/cpanel.yml"
