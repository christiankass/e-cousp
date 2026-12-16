#!/usr/bin/env bash
# Installe e-COUSP RDC sur un serveur neuf (Ubuntu 22.04/24.04 ou Debian 12).
#
# À lancer en root sur le serveur :
#   bash deploy-vps.sh
#
# Le script pose quelques questions (domaine, e-mails), puis :
#   1. met le système à jour, active le pare-feu (22, 80, 443) et fail2ban ;
#   2. installe Docker ;
#   3. récupère le code depuis GitHub (clé de déploiement en lecture seule) ;
#   4. crée le fichier .env avec des mots de passe générés sur place ;
#   5. construit et démarre la plateforme, installe Moodle et les plugins ;
#   6. programme une sauvegarde chaque nuit.
# Aucun mot de passe n'est envoyé ailleurs : ils restent dans /opt/e-cousp/.env
# et /root/ecousp-identifiants.txt (lisibles par root seulement).
# Le script peut être relancé sans risque : il garde le .env et la base existants.

set -euo pipefail

REPO_SSH="${ECOUSP_REPO:-git@github.com:christiankass/e-cousp.git}"
REPO_WEB="https://github.com/christiankass/e-cousp"
BRANCH="${ECOUSP_BRANCH:-main}"
APP_DIR="${ECOUSP_DIR:-/opt/e-cousp}"
DEPLOY_KEY=/root/.ssh/ecousp_deploy
CREDENTIALS=/root/ecousp-identifiants.txt

etape() { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
info() { printf '    %s\n' "$*"; }
erreur() { printf '\033[1;31mErreur : %s\033[0m\n' "$*" >&2; exit 1; }

[ "$(id -u)" -eq 0 ] || erreur "lancer ce script en root (ou avec sudo)."
[ -r /etc/os-release ] || erreur "système non reconnu."
. /etc/os-release
case "${ID:-}" in
    ubuntu|debian) ;;
    *) erreur "système $ID non prévu : utiliser Ubuntu 22.04/24.04 ou Debian 12." ;;
esac

export DEBIAN_FRONTEND=noninteractive

server_ip() {
    [ -n "${ECOUSP_IP:-}" ] && { echo "$ECOUSP_IP"; return; }
    ip -4 route get 1.1.1.1 2>/dev/null | sed -n 's/.* src \([0-9.]*\).*/\1/p' | head -n1
}

# ---------------------------------------------------------------------------
# Questions (seulement à la première installation)
# ---------------------------------------------------------------------------
NEW_ENV=0
if [ ! -f "$APP_DIR/.env" ]; then
    NEW_ENV=1
    IP="$(server_ip)"
    cat <<TXT

Installation d'e-COUSP RDC sur ce serveur (adresse IP : ${IP:-inconnue}).
Trois questions, puis tout se fait seul (20 à 30 minutes).

TXT
    read -rp "1. Nom de domaine (ex. formation.mondomaine.org), vide pour démarrer avec l'adresse IP : " DOMAIN
    DOMAIN="$(printf '%s' "$DOMAIN" | tr -d '[:space:]' | sed 's#^https\?://##; s#/.*$##' | tr 'A-Z' 'a-z')"
    while :; do
        read -rp "2. Adresse e-mail de l'administrateur (alertes du certificat HTTPS aussi) : " ADMIN_EMAIL
        [[ "$ADMIN_EMAIL" =~ ^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$ ]] && break
        echo "   Adresse invalide."
    done
    echo "3. Envoi des e-mails (activation des comptes, mot de passe oublié)."
    echo "   Avec Gmail : adresse Gmail + mot de passe d'application (16 lettres)."
    read -rp "   Adresse Gmail d'envoi, vide pour configurer plus tard : " SMTP_USER
    SMTP_PASS=""
    if [ -n "$SMTP_USER" ]; then
        read -rsp "   Mot de passe d'application (rien ne s'affiche) : " SMTP_PASS
        echo
        SMTP_PASS="$(printf '%s' "$SMTP_PASS" | tr -d '[:space:]')"
    fi

    if [ -n "$DOMAIN" ]; then
        DNS_IP="$(getent ahostsv4 "$DOMAIN" 2>/dev/null | awk 'NR==1{print $1}')"
        if [ "$DNS_IP" != "$IP" ]; then
            echo
            echo "Attention : $DOMAIN pointe vers « ${DNS_IP:-rien} », pas vers $IP."
            echo "Le certificat HTTPS ne sera obtenu qu'une fois l'enregistrement DNS A corrigé."
            read -rp "Continuer quand même ? (o/N) " ok
            [[ "$ok" =~ ^[oOyY]$ ]] || exit 1
        fi
    fi
fi

# ECOUSP_CI=1 : essai automatique (GitHub Actions), sans toucher au système.
if [ "${ECOUSP_CI:-0}" != 1 ]; then
etape "Mise à jour du système et outils de base"
apt-get update -q
apt-get -yq upgrade
apt-get install -yq ca-certificates curl git openssl ufw fail2ban unattended-upgrades cron
systemctl enable --now fail2ban cron >/dev/null 2>&1 || true
dpkg-reconfigure -f noninteractive unattended-upgrades >/dev/null 2>&1 || true
timedatectl set-timezone Africa/Kinshasa 2>/dev/null || true

# Mémoire d'appoint : la construction de l'image et Moodle en ont besoin.
if ! swapon --show | grep -q . && [ ! -f /swapfile ]; then
    etape "Création d'un fichier d'échange de 2 Go"
    fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile >/dev/null && swapon /swapfile
    grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

etape "Pare-feu : SSH, HTTP et HTTPS seulement"
ufw allow OpenSSH >/dev/null
ufw allow 80/tcp >/dev/null
ufw allow 443/tcp >/dev/null
ufw allow 443/udp >/dev/null
ufw --force enable >/dev/null
ufw status | sed 's/^/    /'

if ! command -v docker >/dev/null 2>&1; then
    etape "Installation de Docker"
    curl -fsSL https://get.docker.com | sh
fi
systemctl enable --now docker >/dev/null
fi
docker compose version >/dev/null || erreur "Docker Compose introuvable."

# ---------------------------------------------------------------------------
etape "Récupération du code e-COUSP"
mkdir -p /root/.ssh && chmod 700 /root/.ssh
if [ ! -f "$DEPLOY_KEY" ]; then
    ssh-keygen -q -t ed25519 -N '' -C "deploiement-ecousp@$(hostname)" -f "$DEPLOY_KEY"
fi
grep -q '^github.com ' /root/.ssh/known_hosts 2>/dev/null \
    || ssh-keyscan -t ed25519 github.com >> /root/.ssh/known_hosts 2>/dev/null
export GIT_SSH_COMMAND="ssh -i $DEPLOY_KEY -o IdentitiesOnly=yes"

until git ls-remote "$REPO_SSH" >/dev/null 2>&1; do
    cat <<TXT

    Le dépôt est privé : ce serveur a besoin d'une clé de lecture.
    1. Ouvrir : $REPO_WEB/settings/keys/new
    2. Title : VPS Contabo     (ne PAS cocher « Allow write access »)
    3. Key : coller la ligne ci-dessous, puis « Add key »

$(cat "$DEPLOY_KEY.pub")

TXT
    read -rp "    Appuyer sur Entrée une fois la clé ajoutée... " _
done

if [ -d "$APP_DIR/.git" ]; then
    git -C "$APP_DIR" config core.sshCommand "$GIT_SSH_COMMAND"
    git -C "$APP_DIR" fetch -q origin "$BRANCH"
    git -C "$APP_DIR" checkout -q "$BRANCH"
    git -C "$APP_DIR" merge -q --ff-only "origin/$BRANCH"
else
    git clone -q --branch "$BRANCH" "$REPO_SSH" "$APP_DIR"
    git -C "$APP_DIR" config core.sshCommand "$GIT_SSH_COMMAND"
fi
info "Version : $(git -C "$APP_DIR" log -1 --format='%h %s')"
cd "$APP_DIR"

# ---------------------------------------------------------------------------
if [ "$NEW_ENV" -eq 1 ]; then
    etape "Création du fichier .env (mots de passe générés sur ce serveur)"
    DB_PASS="$(openssl rand -hex 24)"
    ADMIN_PASS="Ec-$(openssl rand -hex 6)-$(openssl rand -base64 12 | tr -dc 'A-Za-z0-9' | head -c 8)7"
    if [ -n "$DOMAIN" ]; then
        WWWROOT="https://$DOMAIN"; SITE_ADDRESS="$DOMAIN"; SSLPROXY=1
    else
        WWWROOT="http://$IP"; SITE_ADDRESS=":80"; SSLPROXY=0
    fi
    if [ -n "$SMTP_USER" ]; then
        SMTP_HOST="smtp.gmail.com:587"; SMTP_SECURE="tls"; NOREPLY="$SMTP_USER"
    else
        SMTP_HOST=""; SMTP_SECURE=""; NOREPLY="noreply@${DOMAIN:-ecousp.local}"
    fi
    umask 077
    cat > .env <<ENV
# Production e-COUSP RDC. Fichier créé par scripts/deploy-vps.sh le $(date '+%Y-%m-%d').
# Contient des secrets : ne jamais le copier sur GitHub ni dans une messagerie.
COMPOSE_FILE=docker-compose.prod.yml
COMPOSE_PROJECT_NAME=ecousp
MOODLE_BRANCH=MOODLE_405_STABLE

MOODLE_WWWROOT=$WWWROOT
MOODLE_SSLPROXY=$SSLPROXY
ECOUSP_SITE_ADDRESS=$SITE_ADDRESS
ECOUSP_ACME_EMAIL=$ADMIN_EMAIL

POSTGRES_DB=moodle
POSTGRES_USER=moodle
POSTGRES_PASSWORD=$DB_PASS

MOODLE_ADMIN_USER=admin
MOODLE_ADMIN_PASSWORD=$ADMIN_PASS
MOODLE_ADMIN_EMAIL=$ADMIN_EMAIL
MOODLE_SITE_FULLNAME="e-COUSP RDC - Académie des Urgences de Santé Publique"
MOODLE_SITE_SHORTNAME=e-COUSP

MOODLE_SMTP_HOST=$SMTP_HOST
MOODLE_SMTP_USER=$SMTP_USER
MOODLE_SMTP_PASSWORD=$SMTP_PASS
MOODLE_SMTP_SECURE=$SMTP_SECURE
MOODLE_NOREPLY_ADDRESS=$NOREPLY
ENV
    cat > "$CREDENTIALS" <<CRED
e-COUSP RDC - identifiants de production ($(date '+%Y-%m-%d'))
Adresse : $WWWROOT
Administrateur : admin
Mot de passe : $ADMIN_PASS
(Changer ce mot de passe après la première connexion, puis supprimer ce fichier.)
CRED
    chmod 600 .env "$CREDENTIALS"
    umask 022
else
    info "Fichier .env existant conservé."
fi
set -a; . ./.env; set +a
[ "${COMPOSE_FILE:-}" = "docker-compose.prod.yml" ] || erreur ".env doit contenir COMPOSE_FILE=docker-compose.prod.yml."

# ---------------------------------------------------------------------------
etape "Construction des images (10 à 20 minutes la première fois)"
docker compose build --pull
etape "Démarrage des services"
docker compose up -d --remove-orphans

info "Attente de la base de données..."
for _ in $(seq 1 60); do
    docker compose exec -T db pg_isready -U "$POSTGRES_USER" -d "$POSTGRES_DB" >/dev/null 2>&1 && break
    sleep 2
done

installed() {
    docker compose exec -T db psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -tAc \
        "SELECT 1 FROM mdl_config WHERE name = 'version'" 2>/dev/null | grep -q 1
}

if installed; then
    etape "Moodle déjà installé : mise à niveau"
    docker compose exec -T --user www-data php php admin/cli/upgrade.php --non-interactive
else
    etape "Installation de Moodle et des plugins e-COUSP"
    ./scripts/install.sh
fi
docker compose exec -T --user www-data php php admin/cli/purge_caches.php

etape "Sauvegarde automatique chaque nuit à 2 h 30"
mkdir -p /etc/cron.d
cat > /etc/cron.d/ecousp-backup <<CRON
# Sauvegarde e-COUSP (base + fichiers), voir $APP_DIR/scripts/backup.sh
30 2 * * * root $APP_DIR/scripts/backup.sh >> /var/log/ecousp-backup.log 2>&1
CRON
chmod 644 /etc/cron.d/ecousp-backup

if [ -n "${MOODLE_SMTP_HOST:-}" ]; then
    etape "Test d'envoi d'un e-mail à $MOODLE_ADMIN_EMAIL"
    docker compose exec -T --user www-data php php local/ecousp/cli/test_email.php --to="$MOODLE_ADMIN_EMAIL" \
        || info "L'e-mail n'est pas parti : vérifier MOODLE_SMTP_* dans $APP_DIR/.env (voir docs/email.md)."
fi

etape "Vérification"
host="${MOODLE_WWWROOT#*://}"
code="000"
for _ in $(seq 1 20); do
    code="$(curl -sk -o /dev/null -w '%{http_code}' --resolve "$host:80:127.0.0.1" --resolve "$host:443:127.0.0.1" \
        "$MOODLE_WWWROOT/login/index.php" || true)"
    [ "$code" = 200 ] && break
    sleep 3
done
info "Page de connexion : HTTP $code"
[ "$code" = 200 ] || info "Le site ne répond pas encore normalement : voir « docker compose logs --tail=50 »."

cat <<TXT

e-COUSP est en ligne : $MOODLE_WWWROOT
Identifiants administrateur : cat $CREDENTIALS
Mise à jour après une nouvelle version : $APP_DIR/scripts/update-vps.sh
Sauvegardes : /var/backups/ecousp (journal : /var/log/ecousp-backup.log)
TXT
