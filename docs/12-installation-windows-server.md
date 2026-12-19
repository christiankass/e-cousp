# 12. Installer sur Windows Server (sans Docker)

Pour un serveur **Windows Server** (2019, 2022 ou 2025) qui fait déjà tourner d'autres applications et ne peut pas être réinstallé. Les VPS Contabo n'offrent pas la virtualisation imbriquée : Docker et WSL 2 n'y fonctionnent pas, d'où cette installation « native ». Sur un serveur Linux, préférer [Déployer sur un serveur (VPS)](11-deploiement-vps.md).

Le script `deploy/windows/install-ecousp.ps1` installe tout dans `C:\ecousp`, sans toucher aux autres sites IIS ni aux autres bases de données :

| Élément | Détail |
| --- | --- |
| IIS | Site **e-COUSP** et pool d'applications **ecousp** dédiés ; PHP par FastCGI |
| PHP 8.3 | `C:\ecousp\php` (version NTS officielle de windows.php.net) |
| PostgreSQL 16 | `C:\ecousp\pgsql`, service **ecousp-postgresql**, sur un port libre à partir de 5433, accessible seulement depuis le serveur |
| Moodle 4.5 | `C:\ecousp\moodle` + plugins e-COUSP + paquet de langue français |
| Tâches planifiées | **e-COUSP cron** (chaque minute) et **e-COUSP sauvegarde** (chaque nuit à 2 h 30) |
| HTTPS | Certificat Let's Encrypt par **win-acme** si un nom de domaine est donné, renouvelé automatiquement |
| Secrets | `C:\ecousp\secrets` (mots de passe générés sur place, lisibles par les administrateurs seulement) |

## Avant de commencer

- **Adresse du site** : avec un nom de domaine (enregistrement DNS A vers l'IP du serveur), le site partage les ports 80 et 443 avec les autres sites IIS grâce au nom d'hôte. Sans domaine, il est servi sur `http://IP:8085`.
- Si les ports 80/443 sont pris par un autre logiciel qu'IIS (Apache, nginx…), utiliser un autre port avec `-HttpPort`.
- Prévoir 5 Go de disque libre pour l'installation, plus la place des contenus et des sauvegardes.

## Installation

1. Sur le PC, mettre le dépôt à jour (PowerShell) :

   ```powershell
   cd D:\vide\e-cousp
   git checkout main
   git pull --no-edit origin main
   ```

2. Se connecter au serveur en **Bureau à distance** et copier le fichier `D:\vide\e-cousp\deploy\windows\install-ecousp.ps1` dans `C:\` du serveur (copier sur le PC, coller dans l'Explorateur du serveur).
3. Sur le serveur, ouvrir **PowerShell en tant qu'administrateur** et lancer :

   ```powershell
   powershell -ExecutionPolicy Bypass -File C:\install-ecousp.ps1
   ```

   Avec un domaine : `powershell -ExecutionPolicy Bypass -File C:\install-ecousp.ps1 -Domain formation.mondomaine.org`

4. Répondre aux questions (e-mail de l'administrateur, adresse Gmail d'envoi et mot de passe d'application, ou vide pour plus tard).
5. Le script affiche une **clé de déploiement** : l'ajouter sur GitHub (*Settings > Deploy keys > Add deploy key* du dépôt), **sans** cocher « Allow write access », puis appuyer sur Entrée.
6. Attendre la fin (20 à 40 minutes). Le mot de passe administrateur est dans `C:\ecousp\secrets\identifiants.txt` : le changer à la première connexion.

Le script peut être relancé à tout moment : il garde la base, les fichiers et les mots de passe.

## Passer à un nom de domaine (HTTPS)

Exemple avec Cloudflare et `e-cousp.insp.cd` :

1. Cloudflare > domaine > **DNS > Records > Add record** : type **A**, nom `e-cousp`, l'IP publique du serveur, nuage **gris (DNS only)** pour que Let's Encrypt joigne le serveur.
2. Sur le serveur (PowerShell administrateur), récupérer la dernière version puis relancer l'installateur avec le domaine :

   ```powershell
   powershell -ExecutionPolicy Bypass -File C:\ecousp\src\deploy\windows\update-ecousp.ps1
   powershell -ExecutionPolicy Bypass -File C:\ecousp\src\deploy\windows\install-ecousp.ps1 -Domain e-cousp.insp.cd
   ```

Le site garde son ancienne adresse et reçoit `http://e-cousp.insp.cd` sur le port 80 (partagé avec les autres sites IIS grâce au nom d'hôte), puis le certificat HTTPS (win-acme, renouvelé automatiquement) ; Moodle bascule sur `https://e-cousp.insp.cd`. Pour brancher les e-mails plus tard : relancer l'installateur avec `-SmtpUser adresse@gmail.com` (le mot de passe d'application est demandé sans s'afficher). Tant qu'aucune adresse d'envoi n'est branchée, les nouveaux comptes sont créés sans e-mail de confirmation et connectés tout de suite ; avec `-SmtpUser`, la confirmation par e-mail revient (réglage « Confirmer l'adresse e-mail des nouveaux comptes » dans Administration du site > Plugins > Plugins locaux > e-COUSP).

## Mettre à jour

Après la fusion d'une nouvelle version sur GitHub, sur le serveur (PowerShell administrateur) :

```powershell
powershell -ExecutionPolicy Bypass -File C:\ecousp\src\deploy\windows\update-ecousp.ps1
```

Chaque mois, pour les correctifs de sécurité de Moodle 4.5, ajouter `-UpdateMoodleCore`. Une sauvegarde est faite avant, et le site passe en maintenance pendant la mise à niveau.

## Sauvegardes

`C:\ecousp\backups\daily\<date>` contient `base.dump` (base PostgreSQL), `moodledata.tar.gz` (fichiers), `config.php` et `ecousp.json` (réglages et mots de passe). Conservation : 7 quotidiennes, 4 hebdomadaires, 12 mensuelles. **Copier régulièrement ce dossier hors du serveur.**

Sauvegarde immédiate : `powershell -ExecutionPolicy Bypass -File C:\ecousp\src\deploy\windows\backup-ecousp.ps1`

Restauration (PowerShell administrateur, `$B` = dossier de sauvegarde choisi) :

```powershell
$B = 'C:\ecousp\backups\daily\2026-12-10_0230'
$s = Get-Content -Raw C:\ecousp\secrets\ecousp.json | ConvertFrom-Json
$env:PGPASSWORD = $s.dbPassword
cd C:\ecousp\moodle
C:\ecousp\php\php.exe admin\cli\maintenance.php --enable
C:\ecousp\pgsql\bin\pg_restore.exe -h localhost -p $s.pgPort -U moodle -d moodle --clean --if-exists $B\base.dump
tar.exe -xzf $B\moodledata.tar.gz -C C:\ecousp\moodledata
C:\ecousp\php\php.exe admin\cli\purge_caches.php
C:\ecousp\php\php.exe admin\cli\maintenance.php --disable
```

## Dépannage

| Symptôme | Où regarder |
| --- | --- |
| Erreur 500 | `C:\ecousp\logs\php-errors.log`, puis journaux IIS dans `C:\inetpub\logs\LogFiles` |
| Les e-mails ne partent pas | `C:\ecousp\php\php.exe C:\ecousp\moodle\local\ecousp\cli\test_email.php --to=vous@exemple.org` (depuis `C:\ecousp\moodle`) |
| Tâches planifiées arrêtées | Planificateur de tâches > **e-COUSP cron** : dernier résultat 0 |
| Pas de HTTPS | Vérifier le DNS du domaine, puis relancer `install-ecousp.ps1` |
| Base de données | Services Windows > **ecousp-postgresql** démarré |
