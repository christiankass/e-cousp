# e‑COUSP RDC

Académie des Urgences de Santé Publique : plateforme LMS bilingue (français, anglais) du Centre des Opérations d'Urgences de Santé Publique (COUSP) de la République Démocratique du Congo.

La plateforme repose sur **Moodle 4.5 LTS**, complété par le plugin `local_ecousp` qui porte les besoins propres au COUSP et par le thème `theme_ecousp` (identité visuelle, page d'accueil). Les choix sont expliqués dans le [document de cadrage technique](https://claude.ai/artifact/6gnycB9HhNZgAso2E9GDSy) et résumés dans [docs/architecture.md](docs/architecture.md).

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
| `php` | Moodle 4.5 LTS sous PHP 8.3 avec le plugin `local_ecousp` et le thème `theme_ecousp` |
| `cron` | Tâches planifiées et asynchrones de Moodle (certificats, rappels, notifications) |
| `db` | PostgreSQL 16 |
| `redis` | Sessions et cache |

En développement, les dossiers `moodle-plugins/local/ecousp` et `moodle-plugins/theme/ecousp` sont montés dans les conteneurs : une modification du code est visible sans reconstruire l'image. Après un changement de `version.php`, lancer `docker compose exec --user www-data php php admin/cli/upgrade.php --non-interactive`.

## Structure du dépôt

```
docker/                    Images Moodle (PHP-FPM) et Nginx, configuration
moodle-plugins/local/ecousp Plugin COUSP
moodle-plugins/theme/ecousp Thème COUSP (enfant de Boost)
scripts/install.sh         Installation initiale de la base
docs/                      Architecture et décisions
.github/workflows/ci.yml   Contrôles automatiques
```

## Mettre à jour une installation existante

```bash
git pull
docker compose up -d --build
docker compose exec --user www-data php php admin/cli/upgrade.php --non-interactive
docker compose exec --user www-data php php admin/cli/purge_caches.php
```

L'installation du thème le met en thème du site et ajoute « Catalogue » au menu principal.

### Formations de démonstration

Pour voir la plateforme avec du contenu sur un poste de test (jamais en production) :

```bash
docker compose exec --user www-data php php local/ecousp/cli/demo.php
```

Le script crée une quinzaine de formations fictives réparties en cinq thématiques, publiées dans le catalogue, avec leur programme. Il peut être relancé sans créer de doublons.

## Thème `theme_ecousp`

Thème enfant de Boost, version 0.3.0, style « institutionnel clair » choisi sur maquettes : pages blanches, un seul bleu (#0A58CA), gris neutres, grands titres, cartes sans cadre. Police Inter servie par le thème lui-même (48 Ko, licence OFL), avec repli sur les polices système. Logo de l'INSP.

- **Barre du haut** : logo et nom, menu, recherche dans le catalogue, et pour les visiteurs un bouton « Créer un compte gratuit » quand l'auto-inscription est activée (Administration > Plugins > Authentification).
- **Accueil** : titre et chiffres clés, illustration (ou photo, voir réglages), bandeau des partenaires, « Reprendre ma formation » avec la progression de l'apprenant connecté, « Formations à découvrir » avec onglets par thématique, bandeau certificat, « Comment ça marche ».
- **Pied de page** commun à toutes les pages : présentation, liens vers le catalogue, les formations de l'utilisateur, le support et la politique de conservation des données.
- **Cartes de formation** : image ou couverture générée d'une teinte par thématique, thématique, titre, niveau et durée, accès (gratuit, payant, réservé) et langues.
- **Réglages** (Administration > Apparence > Thèmes > e-COUSP) : photo de l'accueil (par exemple une équipe de riposte sur le terrain) et liste des partenaires, un par ligne. Sans photo, une illustration s'affiche ; sans partenaires, le bandeau est masqué.

## Plugin `local_ecousp`

Ce que contient la version 0.4.0 :

- **Page de présentation** `local/ecousp/course.php` de chaque formation du catalogue : description, programme (sections et activités), public cible, formateurs, et bouton adapté (s'inscrire, continuer, ou formation réservée).
- **Catalogue public** `local/ecousp/catalogue.php` : formations publiées, filtres par thématique, langue, niveau, format et type d'accès, recherche par mot-clé. Les formations réservées n'apparaissent qu'aux personnes inscrites.
- **Fiche catalogue** dans le menu de chaque cours : langues, type d'accès, format, niveau, durée, public cible, confidentialité.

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

1. Champs de profil province et organisation, cohortes provinciales, tableaux de bord.
2. Certificats avec QR code et page publique de vérification.
3. Passerelle de paiement manuel puis prestataire carte et mobile money (mode test).
4. Chaîne vidéo multi-débit (HLS 240p à 720p) et piste audio.
5. Configuration de production : TLS, sauvegardes chiffrées (restic), supervision.
