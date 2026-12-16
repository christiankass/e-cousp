#!/usr/bin/env bash
# Met à jour e-COUSP en production avec la dernière version de GitHub.
# À lancer en root sur le serveur : /opt/e-cousp/scripts/update-vps.sh
# Une sauvegarde est faite avant, le site passe en maintenance pendant la mise à niveau.
set -euo pipefail
cd "$(dirname "$0")/.."
BRANCH="${ECOUSP_BRANCH:-$(git rev-parse --abbrev-ref HEAD)}"

echo "==> Sauvegarde avant mise à jour"
./scripts/backup.sh

echo "==> Récupération de la dernière version ($BRANCH)"
git fetch -q origin "$BRANCH"
git merge --ff-only "origin/$BRANCH"
git log -1 --format='    %h %s'

echo "==> Reconstruction des images"
docker compose build --pull

echo "==> Mise à niveau de Moodle"
docker compose exec -T --user www-data php php admin/cli/maintenance.php --enable || true
docker compose up -d --remove-orphans
docker compose exec -T --user www-data php php admin/cli/upgrade.php --non-interactive
docker compose exec -T --user www-data php php admin/cli/purge_caches.php
docker compose exec -T --user www-data php php admin/cli/maintenance.php --disable
echo "==> Terminé : $(grep '^MOODLE_WWWROOT=' .env | cut -d= -f2)"
