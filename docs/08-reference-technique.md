# 8. Référence technique

Ce document décrit l'architecture du code pour les développeurs qui font évoluer la plateforme. Les choix de fond (pourquoi Moodle, correspondance des profils) sont dans [architecture.md](architecture.md).

## Vue d'ensemble

```
                 Navigateur (ordinateur, téléphone)
                              │ HTTP(S)
                     ┌────────▼────────┐
                     │  web : Nginx    │  fichiers statiques, X-Accel-Redirect
                     └────────┬────────┘
                              │ FastCGI :9000
┌──────────────┐     ┌────────▼────────┐     ┌──────────────┐
│ cron : PHP   │     │ php : PHP-FPM   │────▶│ redis        │ sessions
│ tâches       │     │ Moodle 4.5 LTS  │     └──────────────┘
│ planifiées   │     │ + 3 plugins     │     ┌──────────────┐
└──────┬───────┘     └────────┬────────┘────▶│ db :         │
       │                      │              │ PostgreSQL 16│
       └──────────┬───────────┘              └──────────────┘
                  │ SMTP                     Volumes : dbdata, moodledata
          ┌───────▼───────┐
          │ mailpit (dev) │  ou vrai serveur SMTP
          └───────────────┘
                  ▲
   PawaPay (API mobile money) ──notification──▶ /payment/gateway/ecousp/notify.php
```

| Composant | Technologie | Fichiers |
| --- | --- | --- |
| Image PHP | `php:8.3-fpm-bookworm`, Moodle cloné depuis `MOODLE_405_STABLE`, paquet de langue français | `docker/moodle/Dockerfile` (cible `php`), `docker/moodle/php.ini` |
| Image web | `nginx:1.27`, tourne sous `www-data` pour lire `moodledata` | `docker/moodle/Dockerfile` (cible `web`), `docker/nginx/default.conf` |
| Configuration Moodle | Lue dans les variables d'environnement | `docker/moodle/config.php` |
| Orchestration | Docker Compose | `docker-compose.yml`, `.env.example` |
| Installation | Script Bash | `scripts/install.sh` |

### `config.php`

| Variable d'environnement | Réglage Moodle |
| --- | --- |
| `MOODLE_DB_HOST`, `MOODLE_DB_NAME`, `MOODLE_DB_USER`, `MOODLE_DB_PASSWORD` | Base PostgreSQL (`pgsql`, préfixe `mdl_`) |
| `MOODLE_WWWROOT` | `$CFG->wwwroot` |
| `MOODLE_SSLPROXY=1` | `$CFG->sslproxy` (TLS terminé par un proxy) |
| `MOODLE_REDIS_HOST` | Sessions Redis (préfixe `ecousp_sess_`) |
| `MOODLE_SMTP_HOST`, `_USER`, `_PASSWORD`, `_SECURE`, `MOODLE_NOREPLY_ADDRESS` | Envoi des e-mails |

Autres réglages imposés : `langotherroot = /var/www/langpacks`, `xsendfile = X-Accel-Redirect` (alias `/dataroot/`), `cronclionly`, `disableupdateautodeploy`.

### Nginx

En-têtes de sécurité (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`), compression gzip, téléversements jusqu'à 512 Mo, blocage des fichiers internes de Moodle (`vendor`, `fixtures`, `phpunit.xml`, `db/install.xml`…), envoi des fichiers de `moodledata` par `X-Accel-Redirect` (emplacement interne `/dataroot/`). Le port vu par PHP est repris de l'en-tête `Host`, pour que Moodle fonctionne sur n'importe quel port local.

## Les plugins

| Plugin | Dossier du dépôt | Dossier dans Moodle | Version |
| --- | --- | --- | --- |
| `local_ecousp` | `moodle-plugins/local/ecousp` | `local/ecousp` | voir `version.php` |
| `theme_ecousp` | `moodle-plugins/theme/ecousp` | `theme/ecousp` | voir `version.php` |
| `paygw_ecousp` | `moodle-plugins/payment/gateway/ecousp` | `payment/gateway/ecousp` | voir `version.php` |

En développement, ces dossiers sont montés dans les conteneurs `php`, `cron` et `web` (lecture seule pour `web`). Après un changement de `version.php`, lancer `admin/cli/upgrade.php`.

Toutes les chaînes existent en français (`lang/fr`) et en anglais (`lang/en`).

### `local_ecousp`

#### Pages

| Page | Accès | Rôle |
| --- | --- | --- |
| `catalogue.php` | Public | Catalogue des formations publiées, filtres, recherche |
| `course.php?id=` | Public | Fiche de présentation d'une formation, bouton d'inscription ou de paiement |
| `espace.php` | Connecté | Mon espace : apprenant (`view=learn`) et formateur (`view=teach`) |
| `meta.php?id=` | `moodle/course:update` | Fiche catalogue d'une formation (métadonnées, prix) |
| `review.php?id=` | Une des capacités du circuit | Validation institutionnelle d'une formation |
| `queue.php` | Connecté | Formations qui attendent une action de l'utilisateur |
| `dashboard.php` | `viewnationalreports` ou coordonnateur provincial | Tableaux de bord, liste des apprenants à relancer, export |
| `formateur.php` | Connecté | « Devenir formateur » : demande, puis état de la demande |
| `formateurs.php` | `managetrainers` | Demandes de formateur, nomination directe, retrait du rôle |
| `cours.php[?id=]` | `moodle/course:create` (création) ou `moodle/course:update` | Fiche d'une formation pour le formateur : titre, thématique, résumé, photo, règles du certificat |
| `atelier.php?id=` | `moodle/course:update` | Atelier : modules, activités, soumission à validation |
| `section.php?id=[&section=]` | `moodle/course:manageactivities`, brouillon | Ajouter ou renommer un module |
| `activite.php?id=&section=&kind=` ou `?cmid=` | `moodle/course:manageactivities`, brouillon | Ajouter une leçon, vidéo, document, lien, quiz ou devoir ; modifier une leçon, vidéo ou lien |
| `apprenants.php?id=` | `moodle/grade:viewall` | Apprenants, résultats, note du formateur, délivrance et révocation des certificats et diplômes |
| `certificate.php` | Titulaire, formateur du cours ou `managecertificates` | Téléchargement du PDF d'un certificat |
| `certificates.php` | `managecertificates` | Registre des certificats |
| `verify.php?code=` | Public, non indexée | Vérification d'un certificat |

#### Classes principales (`classes/`)

| Classe | Rôle |
| --- | --- |
| `workflow` | Machine à états du circuit de validation : états, transitions, capacité requise, commentaire obligatoire |
| `review_manager` | Applique une transition, tient l'historique, calcule la file d'attente d'un utilisateur, lit et écrit la fiche catalogue |
| `catalogue` | Requêtes du catalogue, options des métadonnées (langues, accès, format, niveau, confidentialité) |
| `pricing` | Prix d'une formation : crée et règle l'instance `enrol_fee`, désactive l'auto-inscription pour les formations payantes |
| `signup` | Active la création de compte par e-mail, formulaire d'inscription court (l'e-mail devient l'identifiant) |
| `profile` | Champs de profil COUSP (province, organisation, service) |
| `cohorts` | Cohortes provinciales `ecousp_prov_CODE` et leur synchronisation |
| `dashboard` | Calcul des indicateurs (démarrage, achèvement, inactifs, en retard) et droits de lecture |
| `certificate` | Registre des certificats : délivrance automatique ou par le formateur (`award`), certificat ou diplôme, numéro unique, révocation, liens de vérification et LinkedIn |
| `trainer` | Demandes de formateur, rôle `ecousp_trainer`, nomination et retrait, messages |
| `course_builder` | Création de formation et d'activités par le formateur, quiz saisis question par question (convertis en GIFT), achèvement recalculé |
| `learners` | Page Apprenants et notes : résultats, note du formateur (élément manuel du carnet de notes, sur 20) |
| `certificate_pdf` | Génération du PDF (TCPDF, police Inter, code QR) |
| `course_importer` | Import des cours depuis `courses/` (`course.json`, HTML, GIFT) |
| `audit` | Journal d'audit en ajout seul |
| `observer` | Réactions aux événements Moodle |
| `hook_callbacks` | Entrées du menu principal (Catalogue, Mon espace, Suivi des apprenants) |
| `setup` | Données de référence et rôles créés à l'installation |
| `output\*` | Renderables des pages (catalogue, fiche, Mon espace, tableau de bord, vérification) |
| `form\*` | Formulaires (fiche catalogue, action de validation, demande de formateur, fiche formateur, module, activité) |
| `privacy\provider` | Déclaration RGPD |

#### Tables

| Table | Contenu |
| --- | --- |
| `local_ecousp_province` | Les 26 provinces de la RDC (référentiel) |
| `local_ecousp_organisation` | Organisations (COUSP, ministère, partenaires) |
| `local_ecousp_course_meta` | Métadonnées catalogue et état de validation de chaque formation |
| `local_ecousp_review` | Historique de chaque étape du circuit de validation |
| `local_ecousp_assignment` | Formations obligatoires ou recommandées pour une cohorte, avec échéance |
| `local_ecousp_coupon` | Codes de réduction (prévu, pas encore d'écran) |
| `local_ecousp_order` | Commandes (jamais de données de carte, seulement les références du prestataire) |
| `local_ecousp_audit` | Journal en ajout seul des actions de validation et financières |
| `local_ecousp_certificate` | Registre des certificats et diplômes (type, note, formateur), lu par la page publique de vérification |
| `local_ecousp_trainer_req` | Demandes pour devenir formateur et décisions |

#### Capacités

| Capacité | Contexte | Donnée par défaut à | Usage |
| --- | --- | --- | --- |
| `local/ecousp:submitforreview` | Cours | Enseignant, gestionnaire | Soumettre, lancer une révision |
| `local/ecousp:review` | Cours | Gestionnaire, relecteur, responsable pédagogique | Relecture scientifique |
| `local/ecousp:validate` | Cours | Gestionnaire, responsable pédagogique | Validation pédagogique |
| `local/ecousp:approve` | Cours | Gestionnaire, responsable pédagogique | Approuver, publier, archiver, restaurer |
| `local/ecousp:viewprovincereports` | Catégorie | Gestionnaire, coordonnateur provincial, responsable pédagogique | Tableau de bord provincial |
| `local/ecousp:viewnationalreports` | Système | Gestionnaire, responsable pédagogique | Tableau de bord global |
| `local/ecousp:managepayments` | Système | Gestionnaire | Gestion des paiements |
| `local/ecousp:managereferencedata` | Système | Gestionnaire | Référentiels (provinces, organisations) |
| `local/ecousp:managecertificates` | Système | Gestionnaire | Registre des certificats |
| `local/ecousp:managetrainers` | Système | Gestionnaire, responsable pédagogique | Accepter, refuser, nommer, retirer les formateurs |
| `local/ecousp:issuecertificates` | Cours | Enseignant, gestionnaire | Délivrer et révoquer les certificats et diplômes de la formation |

#### Événements, crochets, messages, tâches

| Type | Élément | Effet |
| --- | --- | --- |
| Événement | `\core\event\user_created`, `user_updated` | Met à jour la cohorte provinciale du compte |
| Événement | `\core\event\course_completed` | Délivre le certificat (sauf formations « délivré par le formateur ») |
| Crochet | `\core\hook\navigation\primary_extend` | Ajoute Catalogue, Mon espace, Suivi des apprenants au menu |
| Callback | `local_ecousp_extend_navigation_course` | Ajoute Fiche catalogue et Validation institutionnelle au menu « Plus » du cours |
| Callback | `local_ecousp_extend_signup_form` | Formulaire d'inscription court |
| Message | `certificateissued` | Notification (cloche et e-mail) à la délivrance d'un certificat |
| Tâche | `\local_ecousp\task\sync_province_cohorts` | Chaque nuit à 2 h |
| Tâche | `\local_ecousp\task\issue_certificates` | Chaque heure |

#### Scripts en ligne de commande (`cli/`)

Tous se lancent avec `docker compose exec --user www-data php php local/ecousp/cli/<script>.php`.

| Script | Rôle | Production |
| --- | --- | --- |
| `import_courses.php` | Importe les cours de `courses/` (`--list`, `--course=CODE`, `--update`) | Oui |
| `test_email.php` | Envoie un e-mail de test (`--to=`, `--verbose`) | Oui |
| `demo.php` | Formations fictives avec photos | **Non** |
| `demo_learners.php` | 180 apprenants fictifs, comptes `responsable.demo` et `coordo.nordkivu` | **Non** |
| `demo_accounts.php` | Comptes `apprenant.demo` et `formateur.test` (`--password=`) | **Non** |
| `demo_payments.php` | Prix et paiements de test | **Non** |

### `theme_ecousp`

Thème enfant de Boost, style « institutionnel clair » ([DESIGN.md](DESIGN.md)).

| Élément | Fichier |
| --- | --- |
| Page d'accueil (titre, chiffres clés, partenaires, Reprendre ma formation, formations par thématique, certificat, comment ça marche) | `layout/frontpage.php`, `templates/home.mustache`, `classes/output/home.php` |
| Barre du haut (recherche, Créer un compte gratuit) | `templates/theme_boost/navbar.mustache`, `classes/output/core_renderer.php` |
| Pied de page commun | `templates/sitefooter.mustache`, `templates/theme_boost/footer.mustache` |
| Carte de formation | `templates/local_ecousp/course_card.mustache` (surcharge du gabarit du plugin) |
| Formulaire d'inscription | `templates/core/signup_form_layout.mustache` |
| Styles (Tailwind CSS) | `tailwind/` (sources : `base/`, `components/`, `pages/`, `moodle/`, `local/`, `payment/`), compilées dans `style/ecousp.css` par `npm run build:css` ; jetons dans `tailwind.config.js` à la racine du dépôt |
| Variables Bootstrap des pages de Moodle | `scss/pre.scss` (même bleu et même police pour l'administration, l'éditeur, les quiz) |
| Réglages | `settings.php` (photo d'accueil, partenaires) |
| Images et police | `pix/` (logo INSP, photo d'accueil, voir `pix/CREDITS.md`), police Inter (licence OFL) |

L'installation du thème le règle comme thème du site.

La feuille `style/ecousp.css` porte aussi les styles des écrans de `local_ecousp` et de `paygw_ecousp`, qui n'ont plus de `styles.css` : ces plugins s'affichent avec le thème e-COUSP. Choix techniques : Tailwind 3 (sa sortie n'est pas dans des « cascade layers », que les styles de Boost écraseraient, et ses couleurs restent lisibles par les anciens navigateurs Android), préfixe `tw-` pour ne pas entrer en collision avec les classes de Bootstrap (`.collapse`, `.container`...), « preflight » coupé pour laisser les pages de Moodle intactes.

### `paygw_ecousp`

Moyen de paiement branché sur l'API de paiement de Moodle (`core_payment`) et la méthode d'inscription « Inscription après paiement » (`enrol_fee`).

| Fichier | Rôle |
| --- | --- |
| `classes/gateway.php` | Déclaration du moyen de paiement, devises, formulaire de configuration du compte (prestataire, clé) |
| `classes/transaction.php` | Une tentative de paiement (table `paygw_ecousp_tx`) et ses changements d'état |
| `classes/provider/base.php` | Interface commune des prestataires |
| `classes/provider/simulation.php` | Mode test (`simulation`) : écran simulé, aucun argent |
| `classes/provider/pawapay.php` | PawaPay : bac à sable (`pawapaysandbox`) et paiements réels (`pawapay`), jeton API `pawapaytoken` ; paiement direct, l'apprenant valide avec son code PIN sur son téléphone |
| `classes/task/check_pending.php` | Toutes les 10 minutes : relit les paiements en attente, annule ceux de plus de 24 h |
| `db/upgrade.php` | Remet en mode test un compte encore réglé sur l'ancien prestataire CinetPay |
| `classes/setup.php`, `cli/setup.php` | Active le moyen de paiement et `enrol_fee`, crée le compte « COUSP : paiements des formations » en mode test |
| `checkout.php` | Page de paiement (choix du moyen, numéro) |
| `simulate.php` | Écran du mode test (confirmer, refuser, annuler) |
| `return.php` | Retour de l'apprenant après le paiement |
| `notify.php` | Notification du prestataire (l'état est toujours relu auprès de son API) |
| `receipt.php` | Reçu imprimable |
| `transactions.php` | Registre des paiements |
| `amd/src/gateways_modal.js` | Ouverture de la page de paiement depuis Moodle |

Capacité : `paygw/ecousp:viewtransactions` (registre). Détails fonctionnels et sécurité : [paiements.md](paiements.md).

## Cours en fichiers

Les cours du COUSP sont dans `moodle-plugins/local/ecousp/courses/<code>/` : `course.json`, leçons HTML, quiz GIFT, image de couverture. Format complet : [contenus.md](contenus.md).

## Tests et intégration continue

Le fichier `.github/workflows/ci.yml` s'exécute à chaque pull request et à chaque push sur `main` :

- pour chacun des trois plugins, avec Moodle 4.5, PHP 8.3 et PostgreSQL 16 : lint PHP, style de code Moodle (`phpcs`), validation du plugin, points de sauvegarde de mise à jour, tests **PHPUnit** ;
- construction des images Docker, validation de `docker-compose.yml` et vérification que Nginx peut lire les fichiers de `moodledata`.

Tests PHPUnit :

- `local_ecousp/tests/` : catalogue, fiche de présentation, circuit de validation (`workflow`, `review_manager`), inscription, Mon espace, cohortes, tableaux de bord, prix, certificats, installation, import des cours (tous les cours du dépôt sont importés : une erreur dans un `course.json` ou un fichier GIFT fait échouer la CI) ;
- `theme_ecousp/tests/` : page d'accueil ;
- `paygw_ecousp/tests/` : transactions (états, inscription unique, montants).

En local, avec [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/) :

```bash
moodle-plugin-ci install --plugin ./moodle-plugins/local/ecousp --db-host=127.0.0.1
moodle-plugin-ci phpunit
```

## Conventions de développement

- Branches : `feat/…` pour une fonctionnalité, `fix/…` pour une correction, à partir de `main` à jour ; une pull request par sujet, fusionnée quand la CI est verte.
- Style de code Moodle (contrôlé par `phpcs`), chaînes dans `lang/en` et `lang/fr`, aucune chaîne en dur dans le code ou les gabarits.
- Toute modification de la base passe par `db/install.xml` et `db/upgrade.php`, avec un nouveau numéro dans `version.php`.
- Données personnelles : toute nouvelle table qui en contient est déclarée dans `classes/privacy/provider.php`.
- Interface : suivre [DESIGN.md](DESIGN.md) (un seul bleu, fond blanc, police Inter, accessibilité AA).
- Ne jamais nommer une méthode d'un `persistent` `get_<champ>` : Moodle l'appelle comme accesseur (boucle infinie rencontrée dans `paygw_ecousp`).
