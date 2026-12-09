# 11. Déployer sur un serveur (VPS)

Ce guide installe e-COUSP en production sur un serveur virtuel (VPS), par exemple chez Contabo. Un script fait tout : mise à jour du système, pare-feu, Docker, code, mots de passe, HTTPS, installation de Moodle et sauvegardes nocturnes.

## Ce qu'il faut

| Élément | Détail |
| --- | --- |
| Serveur | **Ubuntu 24.04** (ou 22.04, ou Debian 12), 4 processeurs, 8 Go de mémoire, 100 Go de disque conseillés |
| Accès | Le mot de passe root (ou une clé SSH), pour se connecter avec `ssh root@IP` |
| Nom de domaine (facultatif) | Un enregistrement DNS **A** du domaine vers l'IP du serveur. Sans domaine, le site démarre en `http://IP` (sans HTTPS) |
| E-mails (facultatif) | Une adresse Gmail et son mot de passe d'application (voir [email.md](email.md)), ou un vrai service SMTP plus tard |
| Compte GitHub | Pour ajouter la clé de lecture du dépôt (le dépôt est privé) |

### Pourquoi pas Windows Server

e-COUSP tourne dans des conteneurs Docker **Linux**. Sur Windows Server, ces conteneurs demandent WSL 2 ou Hyper-V, donc la virtualisation imbriquée, que les VPS Contabo n'offrent pas (seulement les serveurs dédiés et VDS). Il faut donc soit un VPS sous Linux (chez Contabo : panneau client, le VPS, menu **⋮ > Reinstall**, image **Ubuntu 24.04** ; la réinstallation **efface tout** le contenu du serveur), soit l'installation native décrite dans [Installer sur Windows Server](12-installation-windows-server.md).

## Installation (une seule fois)

Dans PowerShell sur le PC, depuis le dépôt à jour :

```powershell
cd D:\vide\e-cousp
git checkout main
git pull --no-edit origin main
scp .\scripts\deploy-vps.sh root@IP_DU_VPS:/root/
ssh root@IP_DU_VPS
```

Puis, sur le serveur (la fenêtre PowerShell est maintenant connectée au VPS) :

```bash
bash /root/deploy-vps.sh
```

Le script pose trois questions : nom de domaine (vide = adresse IP), e-mail de l'administrateur, adresse Gmail et mot de passe d'application (vide = plus tard). Il affiche ensuite une **clé de déploiement** : l'ajouter sur GitHub, page *Settings > Deploy keys > Add deploy key* du dépôt, **sans** cocher « Allow write access », puis appuyer sur Entrée. La suite dure 20 à 30 minutes.

À la fin, le script affiche l'adresse du site. Le mot de passe administrateur est sur le serveur :

```bash
cat /root/ecousp-identifiants.txt
```

Le changer à la première connexion (**Profil > Modifier le mot de passe**), puis supprimer ce fichier : `rm /root/ecousp-identifiants.txt`.

### Ce que le script met en place

- Pare-feu `ufw` : seuls les ports 22 (SSH), 80 et 443 sont ouverts ; `fail2ban` bloque les essais de mot de passe SSH répétés ; mises à jour de sécurité automatiques d'Ubuntu.
- Code dans `/opt/e-cousp`, fichier `/opt/e-cousp/.env` créé sur place (lisible par root seulement) avec des mots de passe générés au hasard. Aucun secret ne passe par GitHub ni par le chat.
- Pile `docker-compose.prod.yml` : PostgreSQL, Redis, PHP-FPM, cron Moodle, Nginx et **Caddy**, qui obtient et renouvelle seul le certificat HTTPS Let's Encrypt. Pas de Mailpit, aucun montage de code depuis le disque.
- Sauvegarde chaque nuit à 2 h 30 (heure de Kinshasa) dans `/var/backups/ecousp` : 7 quotidiennes, 4 hebdomadaires, 12 mensuelles.
- Les paiements restent en **mode test** tant que la validation juridique et fiscale n'est pas faite.

Le script peut être relancé : il garde le `.env` et la base existants et fait une mise à niveau.

## Ajouter un nom de domaine plus tard

1. Créer l'enregistrement DNS **A** du domaine vers l'IP du serveur et attendre qu'il réponde (`ping formation.mondomaine.org`).
2. Sur le serveur, dans `/opt/e-cousp/.env` (`nano /opt/e-cousp/.env`) :

   ```ini
   MOODLE_WWWROOT=https://formation.mondomaine.org
   MOODLE_SSLPROXY=1
   ECOUSP_SITE_ADDRESS=formation.mondomaine.org
   ```

3. Appliquer :

   ```bash
   cd /opt/e-cousp
   docker compose up -d
   docker compose exec -T --user www-data php php admin/cli/cfg.php --name=cookiesecure --set=1
   docker compose exec -T --user www-data php php admin/cli/purge_caches.php
   ```

Les liens déjà envoyés avec l'ancienne adresse (certificats déjà délivrés, e-mails) pointeront encore vers l'IP : mieux vaut fixer le domaine avant d'ouvrir la plateforme.

## Mettre à jour après une nouvelle version

Après la fusion d'une PR sur GitHub, sur le serveur :

```bash
/opt/e-cousp/scripts/update-vps.sh
```

Le script fait une sauvegarde, récupère la dernière version, reconstruit les images, met le site en maintenance le temps de la mise à niveau, puis le rouvre.

## Commandes utiles sur le serveur

```bash
cd /opt/e-cousp
docker compose ps                       # état des services
docker compose logs --tail=100 caddy    # journal HTTPS (certificat)
docker compose logs --tail=100 php      # erreurs PHP
docker compose exec -T --user www-data php php local/ecousp/cli/test_email.php --to=vous@exemple.org
./scripts/backup.sh                     # sauvegarde immédiate
```

Pour changer les réglages SMTP : modifier `MOODLE_SMTP_*` dans `.env`, puis `docker compose up -d` (voir [email.md](email.md)).

## Restaurer une sauvegarde

Chaque dossier de `/var/backups/ecousp/daily/` contient `base.dump`, `moodledata.tar.gz`, `env` (copie du `.env`) et `version.txt`.

```bash
cd /opt/e-cousp
B=/var/backups/ecousp/daily/2026-12-10_0230      # dossier choisi
docker compose exec -T --user www-data php php admin/cli/maintenance.php --enable
docker compose exec -T db pg_restore -U moodle -d moodle --clean --if-exists < "$B/base.dump"
docker compose exec -T php sh -c 'find /var/www/moodledata -mindepth 1 -maxdepth 1 ! -name climaintenance.html -exec rm -rf {} +'
docker compose exec -T php tar -C /var/www/moodledata -xzf - < "$B/moodledata.tar.gz"
docker compose exec -T php chown -R www-data:www-data /var/www/moodledata
docker compose exec -T --user www-data php php admin/cli/purge_caches.php
docker compose exec -T --user www-data php php admin/cli/maintenance.php --disable
```

Sur un serveur neuf : lancer d'abord `deploy-vps.sh`, remplacer `/opt/e-cousp/.env` par le fichier `env` de la sauvegarde **avant** la première installation, puis restaurer comme ci-dessus.

## Ce qui reste à faire

- Copier les sauvegardes **hors du serveur** (par exemple avec `restic` vers un stockage objet), et les chiffrer.
- Une sonde externe qui alerte si le site ne répond plus (UptimeRobot, Better Stack…).
- Un vrai service d'envoi d'e-mails à l'adresse du domaine (Gmail est limité à environ 500 envois par jour).
- Le reste de la liste de [Préparer la mise en ligne](09-mise-en-ligne.md).
