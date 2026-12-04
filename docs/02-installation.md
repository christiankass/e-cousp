# 2. Installation et démarrage local

Ce guide installe e‑COUSP RDC sur un poste Windows pour les essais et les démonstrations. Tout tourne dans des conteneurs Docker : rien n'est installé directement sur Windows à part Docker et Git.

## Prérequis

| Outil | Rôle | Où le trouver |
| --- | --- | --- |
| Docker Desktop | Fait tourner les conteneurs (base de données, Moodle, serveur web) | https://www.docker.com/products/docker-desktop/ |
| Git pour Windows | Récupère le code et fournit **Git Bash** (nécessaire pour le script d'installation) | https://git-scm.com/download/win |
| 8 Go de mémoire vive, 15 Go d'espace disque | Le premier build télécharge Moodle et ses dépendances | |

Docker Desktop doit être **démarré** (icône de la baleine dans la barre des tâches) avant toute commande `docker`.

## Première installation

### 1. Récupérer le code

Dans PowerShell :

```powershell
cd D:\vide
git clone https://github.com/christiankass/e-cousp.git
cd D:\vide\e-cousp
```

### 2. Créer le fichier `.env`

```powershell
Copy-Item .env.example .env
notepad .env
```

Remplacer chaque `changer-moi` (mot de passe de la base, mot de passe de l'administrateur). Sur le poste actuel, le port 8080 est déjà occupé par iVMS-4200 : utiliser le port **8085** :

```ini
MOODLE_WWWROOT=http://localhost:8085
MOODLE_HTTP_PORT=8085
```

Le fichier `.env` contient des mots de passe : il n'est jamais envoyé sur GitHub (il est exclu par `.gitignore`).

Les principales variables :

| Variable | Rôle | Valeur locale |
| --- | --- | --- |
| `MOODLE_WWWROOT` | Adresse de la plateforme, sans `/` final | `http://localhost:8085` |
| `MOODLE_HTTP_PORT` | Port publié sur le PC | `8085` |
| `MOODLE_SSLPROXY` | `1` derrière un proxy qui gère le HTTPS (production) | `0` |
| `POSTGRES_PASSWORD` | Mot de passe de la base | à choisir |
| `MOODLE_ADMIN_USER`, `MOODLE_ADMIN_PASSWORD`, `MOODLE_ADMIN_EMAIL` | Compte administrateur créé à l'installation | à choisir |
| `MOODLE_SMTP_*`, `MOODLE_NOREPLY_ADDRESS` | Envoi des e-mails ; vide = Mailpit | vide |
| `MAILPIT_HTTP_PORT` | Port de la boîte de test | `8025` |

### 3. Construire et démarrer

```powershell
docker compose up -d --build
```

Le premier build prend environ 10 minutes (téléchargement de Moodle 4.5 et des paquets de langue).

### 4. Installer la base Moodle

Ouvrir **Git Bash** dans `D:\vide\e-cousp` (clic droit > « Open Git Bash here ») :

```bash
MSYS_NO_PATHCONV=1 ./scripts/install.sh
```

`MSYS_NO_PATHCONV=1` empêche Git Bash de réécrire les chemins des conteneurs. Le script :

- crée la base de données Moodle et le compte administrateur, en français ;
- applique les réglages de sécurité de base (mots de passe d'au moins 10 caractères, verrouillage après 5 échecs, cookies protégés) ;
- règle le fuseau horaire sur `Africa/Kinshasa` et désactive les blogs ;
- active la création de compte par e-mail et la page d'accueil e‑COUSP ;
- installe le moyen de paiement e‑COUSP et le compte de paiement en **mode test**.

### 5. Ouvrir la plateforme

| Adresse | Contenu |
| --- | --- |
| http://localhost:8085 | La plateforme |
| http://localhost:8025 | Mailpit : tous les e-mails envoyés par la plateforme (confirmation de compte, mot de passe oublié, certificats) |

Se connecter avec le compte administrateur choisi dans `.env`.

### 6. Charger les cours du COUSP

```powershell
docker compose exec --user www-data php php local/ecousp/cli/import_courses.php
```

### 7. (Facultatif) Données de démonstration

À n'utiliser **que sur un poste de test**, jamais en production :

```powershell
# Une quinzaine de formations fictives en cinq thématiques
docker compose exec --user www-data php php local/ecousp/cli/demo.php
# 180 apprenants fictifs (150 en RDC, 30 à l'étranger) pour les tableaux de bord
docker compose exec --user www-data php php local/ecousp/cli/demo_learners.php
# Un apprenant et un formateur de test pour « Mon espace »
docker compose exec --user www-data php php local/ecousp/cli/demo_accounts.php --password="ChoisirUnMotDePasse#2026"
# Prix et paiements de test
docker compose exec --user www-data php php local/ecousp/cli/demo_payments.php
```

Comptes créés :

| Compte | Mot de passe | Usage |
| --- | --- | --- |
| `responsable.demo` | `Demo-COUSP-2026!` | Tableau de bord global |
| `coordo.nordkivu` | `Demo-COUSP-2026!` | Tableau de bord du Nord-Kivu |
| `apprenant.demo`, `formateur.test` | celui passé à `--password` | Mon espace apprenant et formateur |

## Les services

| Service | Rôle |
| --- | --- |
| `web` | Nginx : sert les fichiers statiques et transmet les pages à PHP |
| `php` | Moodle 4.5 LTS sous PHP 8.3, avec les trois plugins COUSP |
| `cron` | Tâches planifiées de Moodle, en continu (certificats, cohortes, paiements en attente, e-mails) |
| `db` | Base PostgreSQL 16 |
| `redis` | Sessions et cache |
| `mailpit` | Boîte e-mail de test (ne pas déployer en production) |

Les dossiers des plugins (`moodle-plugins/...`) sont montés dans les conteneurs : une modification du code est visible sans reconstruire l'image.

## Mettre à jour après une nouvelle version

Après chaque fusion sur GitHub, dans PowerShell :

```powershell
cd D:\vide\e-cousp
git checkout main
git pull --no-edit origin main
docker compose up -d --build
docker compose exec --user www-data php php admin/cli/upgrade.php --non-interactive
docker compose exec --user www-data php php admin/cli/purge_caches.php
```

Si la nouvelle version apporte des cours ou des corrections de cours :

```powershell
docker compose exec --user www-data php php local/ecousp/cli/import_courses.php --update
```

## Arrêter, redémarrer

```powershell
docker compose stop        # arrête sans rien effacer
docker compose start       # redémarre
docker compose ps          # état des services
docker compose logs -f php # journal du service php (Ctrl+C pour quitter)
```

> `docker compose down -v` **efface la base et les fichiers** (les volumes). Ne l'utiliser que pour repartir de zéro.

## Sauvegarder et restaurer (poste local)

Les données sont dans deux volumes Docker : `ecousp_dbdata` (base) et `ecousp_moodledata` (fichiers déposés, certificats, cache).

Les commandes passent par un fichier temporaire dans le conteneur puis `docker compose cp` : une redirection `>` de PowerShell abîmerait les fichiers binaires.

Sauvegarde de la base :

```powershell
cd D:\vide\e-cousp
New-Item -ItemType Directory -Force backups | Out-Null
docker compose exec db sh -c 'pg_dump -U "$POSTGRES_USER" -Fc -f /tmp/moodle.dump "$POSTGRES_DB"'
docker compose cp db:/tmp/moodle.dump backups/moodle.dump
```

Sauvegarde des fichiers :

```powershell
docker compose exec php tar -czf /tmp/moodledata.tar.gz -C /var/www moodledata
docker compose cp php:/tmp/moodledata.tar.gz backups/moodledata.tar.gz
```

Restauration de la base :

```powershell
docker compose stop php cron
docker compose cp backups/moodle.dump db:/tmp/moodle.dump
docker compose exec db sh -c 'pg_restore -U "$POSTGRES_USER" -d "$POSTGRES_DB" --clean --if-exists /tmp/moodle.dump'
docker compose start php cron
docker compose exec --user www-data php php admin/cli/purge_caches.php
```

Restauration des fichiers :

```powershell
docker compose cp backups/moodledata.tar.gz php:/tmp/moodledata.tar.gz
docker compose exec php sh -c 'tar -xzf /tmp/moodledata.tar.gz -C /var/www && chown -R www-data:www-data /var/www/moodledata'
```

Toujours restaurer ensemble une base et des fichiers sauvegardés au même moment.

Le dossier `backups` est ignoré par Git (`.gitignore`) : il n'est jamais envoyé sur GitHub. Pour la production, voir [Préparer la mise en ligne](09-mise-en-ligne.md) : sauvegardes chiffrées et copiées hors du serveur.

## Dépannage de l'installation

| Symptôme | Cause probable | Solution |
| --- | --- | --- |
| `port is already allocated` | Le port 8080 (ou 8085) est pris par un autre logiciel | Changer `MOODLE_HTTP_PORT` **et** `MOODLE_WWWROOT` dans `.env`, puis `docker compose up -d` |
| `install.sh` : chemins `C:/Program Files/Git/...` | Git Bash réécrit les chemins | Lancer avec `MSYS_NO_PATHCONV=1 ./scripts/install.sh` |
| `Remplacer la valeur de ... dans .env` | Un `changer-moi` est resté dans `.env` | Le remplacer, relancer le script |
| La page redirige vers `localhost:8080` | `MOODLE_WWWROOT` ne correspond pas au port | Corriger `.env`, puis `docker compose up -d` |
| Images, logo ou icônes cassés | Ancienne image Nginx | `docker compose up -d --build` puis vider les caches |
| Aucun e-mail reçu | Normal en local : ils sont dans Mailpit | Ouvrir http://localhost:8025 ; pour de vrais e-mails, voir [email.md](email.md) |
| Écran « mise à jour de la base requise » | Le code a changé de version | Lancer `upgrade.php` (voir plus haut) |
| Les changements de style n'apparaissent pas | Cache du thème | Lancer `purge_caches.php` |

D'autres réponses : [Questions fréquentes](10-faq.md).
