#!/usr/bin/env bash
# Sauvegarde de production e-COUSP : base PostgreSQL + fichiers Moodle (moodledata) + .env.
# Lancé chaque nuit par /etc/cron.d/ecousp-backup (installé par deploy-vps.sh).
# Conservation : 7 sauvegardes quotidiennes, 4 hebdomadaires (dimanche), 12 mensuelles (le 1er).
# Restauration : docs/11-deploiement-vps.md, section « Restaurer une sauvegarde ».
set -euo pipefail
cd "$(dirname "$0")/.."
set -a; . ./.env; set +a

DEST="${ECOUSP_BACKUP_DIR:-/var/backups/ecousp}"
STAMP="$(date '+%Y-%m-%d_%H%M')"
WORK="$DEST/daily/$STAMP"
umask 077
mkdir -p "$WORK" "$DEST/weekly" "$DEST/monthly"

echo "$(date '+%F %T') début de la sauvegarde $STAMP"
docker compose exec -T db pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Fc > "$WORK/base.dump"
docker compose exec -T php tar -C /var/www/moodledata \
    --exclude=./cache --exclude=./localcache --exclude=./sessions \
    --exclude=./temp --exclude=./trashdir --exclude=./lock \
    -czf - . > "$WORK/moodledata.tar.gz"
cp .env "$WORK/env"
git log -1 --format='%H %s' > "$WORK/version.txt" 2>/dev/null || true

[ -s "$WORK/base.dump" ] || { echo "Échec : base.dump vide" >&2; exit 1; }

# Copies hebdomadaire et mensuelle (liens physiques : pas d'espace en plus).
if [ "$(date +%u)" = 7 ]; then cp -al "$WORK" "$DEST/weekly/$STAMP"; fi
if [ "$(date +%d)" = 01 ]; then cp -al "$WORK" "$DEST/monthly/$STAMP"; fi

prune() { # dossier, nombre à garder
    find "$1" -mindepth 1 -maxdepth 1 -type d | sort | head -n -"$2" | xargs -r rm -rf
}
prune "$DEST/daily" 7
prune "$DEST/weekly" 4
prune "$DEST/monthly" 12

echo "$(date '+%F %T') sauvegarde terminée : $(du -sh "$WORK" | cut -f1) dans $WORK"
