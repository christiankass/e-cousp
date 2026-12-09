#!/usr/bin/env bash
# Installe la base Moodle et le plugin COUSP dans l'environnement Docker.
# À lancer une seule fois après « docker compose up -d --build ».
set -euo pipefail
cd "$(dirname "$0")/.."

if [ ! -f .env ]; then
    echo "Fichier .env absent : copier .env.example en .env et le compléter." >&2
    exit 1
fi
set -a; . ./.env; set +a

for var in POSTGRES_PASSWORD MOODLE_ADMIN_PASSWORD; do
    if [ "${!var}" = "changer-moi" ]; then
        echo "Remplacer la valeur de $var dans .env avant l'installation." >&2
        exit 1
    fi
done

docker compose exec -T php chown -R www-data:www-data /var/www/moodledata

docker compose exec -T --user www-data php php admin/cli/install_database.php \
    --agree-license \
    --lang=fr \
    --adminuser="${MOODLE_ADMIN_USER}" \
    --adminpass="${MOODLE_ADMIN_PASSWORD}" \
    --adminemail="${MOODLE_ADMIN_EMAIL}" \
    --fullname="${MOODLE_SITE_FULLNAME}" \
    --shortname="${MOODLE_SITE_SHORTNAME}"

# Réglages de sécurité de base (cahier des charges, § 15).
docker compose exec -T --user www-data php php admin/cli/cfg.php --name=passwordpolicy --set=1
docker compose exec -T --user www-data php php admin/cli/cfg.php --name=minpasswordlength --set=10
docker compose exec -T --user www-data php php admin/cli/cfg.php --name=lockoutthreshold --set=5
docker compose exec -T --user www-data php php admin/cli/cfg.php --name=cookiehttponly --set=1
docker compose exec -T --user www-data php php admin/cli/cfg.php --name=lang --set=fr
docker compose exec -T --user www-data php php admin/cli/cfg.php --name=timezone --set=Africa/Kinshasa
docker compose exec -T --user www-data php php admin/cli/cfg.php --name=enableblogs --set=0
# En HTTPS (production), les cookies de session ne partent que sur une connexion chiffrée.
if [[ "${MOODLE_WWWROOT}" == https://* ]]; then
    docker compose exec -T --user www-data php php admin/cli/cfg.php --name=cookiesecure --set=1
fi

# L'installation remet les réglages par défaut après celle des plugins : on rétablit
# ceux du COUSP (création de compte par e-mail, accueil e-COUSP pour les visiteurs).
docker compose exec -T --user www-data php php admin/cli/cfg.php --name=registerauth --set=email
docker compose exec -T --user www-data php php admin/cli/cfg.php --name=authloginviaemail --set=1
docker compose exec -T --user www-data php php admin/cli/cfg.php --name=emailchangeconfirmation --set=1
docker compose exec -T --user www-data php php admin/cli/cfg.php --name=defaulthomepage --set=0
docker compose exec -T --user www-data php php admin/cli/cfg.php --name=frontpage --set=
docker compose exec -T --user www-data php php admin/cli/cfg.php --name=frontpageloggedin --set=
# Paiements des formations : passerelle e-COUSP, inscription après paiement, compte en mode test.
docker compose exec -T --user www-data php php payment/gateway/ecousp/cli/setup.php

echo "Installation terminée : ${MOODLE_WWWROOT}"
