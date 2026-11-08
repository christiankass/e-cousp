# e‑COUSP RDC

Académie des Urgences de Santé Publique : plateforme LMS bilingue (français, anglais) du Centre des Opérations d'Urgences de Santé Publique (COUSP) de la République Démocratique du Congo.

La plateforme repose sur **Moodle 4.5 LTS**, complété par le plugin `local_ecousp` qui porte les besoins propres au COUSP. Les choix sont expliqués dans le [document de cadrage technique](https://claude.ai/artifact/6gnycB9HhNZgAso2E9GDSy) et résumés dans [docs/architecture.md](docs/architecture.md).

> e‑COUSP RDC est une plateforme de **formation**. Elle ne doit jamais contenir de données de patients, de listes nominatives de cas ni d'informations opérationnelles réelles non validées.

## Démarrage en local

Prérequis : Docker et Docker Compose.

```bash
cp .env.example .env          # puis remplacer chaque « changer-moi »
docker compose up -d --build  # premier build : environ 10 minutes
./scripts/install.sh          # crée la base Moodle et installe le plugin COUSP
```

La plateforme répond ensuite sur http://localhost:8080 (port réglable dans `.env`).

Sous Windows, lancer le script depuis Git Bash avec `MSYS_NO_PATHCONV=1 ./scripts/install.sh`, sinon Git Bash réécrit les chemins des conteneurs. Si le port 8080 est déjà pris, changer `MOODLE_HTTP_PORT` et `MOODLE_WWWROOT` dans `.env`.

| Service | Rôle |
| --- | --- |
| `web` | Nginx : fichiers statiques, transmission à PHP-FPM |
| `php` | Moodle 4.5 LTS sous PHP 8.3 avec le plugin `local_ecousp` |
| `cron` | Tâches planifiées et asynchrones de Moodle (certificats, rappels, notifications) |
| `db` | PostgreSQL 16 |
| `redis` | Sessions et cache |

En développement, le dossier `moodle-plugins/local/ecousp` est monté dans les conteneurs : une modification du code est visible sans reconstruire l'image. Après un changement de `version.php`, lancer `docker compose exec --user www-data php php admin/cli/upgrade.php --non-interactive`.

## Structure du dépôt

```
docker/                    Images Moodle (PHP-FPM) et Nginx, configuration
moodle-plugins/local/ecousp Plugin COUSP
scripts/install.sh         Installation initiale de la base
docs/                      Architecture et décisions
.github/workflows/ci.yml   Contrôles automatiques
```

## Plugin `local_ecousp`

Ce que contient la version 0.2.0 :

- **Circuit de validation institutionnelle** (cahier des charges, § 7) : brouillon, relecture scientifique, validation pédagogique, approbation institutionnelle, publication, archivage. Chaque étape est protégée par une capacité, les refus exigent un commentaire, tout est historisé. La publication rend le cours visible, l'archivage le masque.
- **Écrans de validation** : page « Validation institutionnelle » dans le menu de chaque cours (état, actions permises selon le rôle, commentaire, historique) et page `local/ecousp/queue.php` listant les formations qui attendent une action de l'utilisateur.
- **Rôles COUSP** créés à l'installation : relecteur scientifique, coordonnateur provincial de formation, responsable pédagogique COUSP. Les autres profils utilisent les rôles Moodle standards (voir [docs/architecture.md](docs/architecture.md)).
- **Référentiel des 26 provinces** de la RDC et table des organisations.
- **Tables** des métadonnées de catalogue, affectations obligatoires par cohorte, commandes, coupons et journal d'audit.
- **Paiements réels désactivés par défaut** (réglage `local_ecousp/enablerealpayments`) jusqu'à la validation juridique et fiscale de l'institution.
- **Vie privée** : export et anonymisation des données personnelles (RGPD) via l'outil de confidentialité de Moodle.

## Tests

La CI GitHub installe Moodle 4.5 avec PostgreSQL et lance la vérification du style de code Moodle, la validation du plugin et les tests PHPUnit. Pour les lancer en local avec [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/) :

```bash
moodle-plugin-ci install --plugin ./moodle-plugins/local/ecousp --db-host=127.0.0.1
moodle-plugin-ci phpunit
```

## Prochaines étapes

1. Thème bilingue aux couleurs du COUSP et page catalogue avec les filtres du § 5.
2. Champs de profil province et organisation, cohortes provinciales, tableaux de bord.
3. Certificats avec QR code et page publique de vérification.
4. Passerelle de paiement manuel puis prestataire carte et mobile money (mode test).
5. Chaîne vidéo multi-débit (HLS 240p à 720p) et piste audio.
6. Configuration de production : TLS, sauvegardes chiffrées (restic), supervision.
