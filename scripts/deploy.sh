#!/bin/bash
# Build and publish the site (rsync over SSH, no --delete).
# Refuses to upload if the build contains any term listed in configs/blocklist.local (one per line, not tracked).
set -e
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"; cd "$ROOT"
source configs/deploy.conf.local
bundle exec jekyll build --quiet
if [ -s configs/blocklist.local ] && grep -rilf configs/blocklist.local _site; then echo "ABORT: blocked term in build"; exit 1; fi
chmod 755 _site
rsync -rlz --exclude=feed.xml --chmod=D755,F644 --no-owner --no-group -e "ssh -o ConnectTimeout=20" _site/ "$REMOTE_USER@$REMOTE_HOST:$REMOTE_PATH/"
for p in "" talent-yield/ lumenomics/ lumenomics/deck/; do printf '%s ' "https://recursive-capitalism.com/$p"; curl -s -o /dev/null -m 20 -w '%{http_code}\n' "https://recursive-capitalism.com/$p"; done
