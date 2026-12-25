# e‑COUSP RDC

Académie des Urgences de Santé Publique : plateforme LMS bilingue (français, anglais) du Centre des Opérations d'Urgences de Santé Publique (COUSP) de la République Démocratique du Congo.

La plateforme repose sur **Moodle 4.5 LTS**, complété par le plugin `local_ecousp` qui porte les besoins propres au COUSP et par le thème `theme_ecousp` (identité visuelle, page d'accueil). Les choix sont expliqués dans le [document de cadrage technique](https://claude.ai/artifact/6gnycB9HhNZgAso2E9GDSy) et résumés dans [docs/architecture.md](docs/architecture.md).

**Documentation complète** (présentation, installation, guides de l'apprenant, du formateur, de la validation, du suivi et de l'administrateur, référence technique, mise en ligne, FAQ) : [docs/README.md](docs/README.md).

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
| `php` | Moodle 4.5 LTS sous PHP 8.3 avec le plugin `local_ecousp`, le moyen de paiement `paygw_ecousp` et le thème `theme_ecousp` |
| `cron` | Tâches planifiées et asynchrones de Moodle (certificats, rappels, notifications) |
| `db` | PostgreSQL 16 |
| `redis` | Sessions et cache |
| `mailpit` | Boîte e-mail de test : capture les e-mails envoyés par Moodle, lisibles sur http://localhost:8025 |

### Inscription et e-mails

Les visiteurs créent leur compte avec le bouton « Créer un compte gratuit » (barre du haut, page de connexion, pied de page). Moodle envoie alors un e-mail de confirmation : le compte n'est actif qu'après un clic sur le lien reçu.

En local, aucun e-mail ne sort de la machine : Mailpit les capture tous. Ouvrir http://localhost:8025 pour lire l'e-mail de confirmation et cliquer sur le lien. Pour envoyer de vrais e-mails (essai avec Gmail ou production), suivre [docs/email.md](docs/email.md) : réglages de `.env`, puis test avec `local/ecousp/cli/test_email.php`.

En développement, les dossiers `moodle-plugins/local/ecousp` et `moodle-plugins/theme/ecousp` sont montés dans les conteneurs : une modification du code est visible sans reconstruire l'image. Après un changement de `version.php`, lancer `docker compose exec --user www-data php php admin/cli/upgrade.php --non-interactive`.

## Structure du dépôt

```
docker/                    Images Moodle (PHP-FPM) et Nginx, configuration
moodle-plugins/local/ecousp Plugin COUSP
moodle-plugins/theme/ecousp Thème COUSP (enfant de Boost)
moodle-plugins/payment/gateway/ecousp Paiement par mobile money et carte
scripts/install.sh         Installation initiale de la base
tailwind.config.js         Design system (couleurs, typographie, rayons...) pour Tailwind CSS
package.json               Compilation de la feuille du thème : npm run build:css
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

### Cours du COUSP

Les premiers vrais cours (Système de gestion des incidents, Règlement sanitaire international, et quatre plans de cours en brouillon) sont livrés sous forme de fichiers dans `moodle-plugins/local/ecousp/courses/`. Pour les importer, sur un poste de test comme en production :

```bash
docker compose exec --user www-data php php local/ecousp/cli/import_courses.php
```

La commande peut être relancée sans créer de doublons ; `--update` applique les corrections apportées aux fichiers. Format des fichiers et règles de rédaction : [docs/contenus.md](docs/contenus.md).

### Formations et comptes de démonstration

Pour voir la plateforme avec du contenu sur un poste de test (jamais en production) :

```bash
docker compose exec --user www-data php php local/ecousp/cli/demo.php
```

Le script crée une quinzaine de formations fictives réparties en cinq thématiques, publiées dans le catalogue, avec leur programme. Il peut être relancé sans créer de doublons.

Pour voir les tableaux de bord avec des chiffres, ajouter ensuite 180 apprenants fictifs (150 répartis dans les provinces de la RDC, 30 dans d'autres pays), avec une progression variée :

```bash
docker compose exec --user www-data php php local/ecousp/cli/demo_learners.php
```

Il crée aussi deux comptes de test, `responsable.demo` (vue globale) et `coordo.nordkivu` (vue Nord-Kivu), mot de passe `Demo-COUSP-2026!`. À ne jamais lancer en production.

Pour essayer « Mon espace » avec un apprenant et un formateur de test (`apprenant.demo` et `formateur.test`, même mot de passe) :

```bash
docker compose exec --user www-data php php local/ecousp/cli/demo_accounts.php --password="ChoisirUnMotDePasse#2026"
```

## Thème `theme_ecousp`

Thème enfant de Boost, version 0.6.0, style « institutionnel clair » choisi sur maquettes : pages blanches, un seul bleu (#0A58CA), gris neutres, grands titres, cartes sans cadre. Police Inter servie par le thème lui-même (48 Ko, licence OFL), avec repli sur les polices système. Logo de l'INSP.

- **Barre du haut** : logo et nom, menu (Accueil, Catalogue, Mon espace), recherche dans le catalogue, et pour les visiteurs un bouton « Créer un compte gratuit » (la création de compte par e-mail est activée par le plugin `local_ecousp`).
- **Accueil** : titre et chiffres clés, illustration (ou photo, voir réglages), bandeau des partenaires, « Reprendre ma formation » avec la progression de l'apprenant connecté, « Formations à découvrir » avec onglets par thématique, bandeau certificat, « Comment ça marche ».
- **Pied de page** commun à toutes les pages : présentation, liens vers le catalogue, les formations de l'utilisateur, le support et la politique de conservation des données.
- **Cartes de formation** : image ou couverture générée d'une teinte par thématique, thématique, titre, niveau et durée, accès (gratuit, payant, réservé) et langues.
- **Styles : Tailwind CSS.** Toutes les pages propres à e-COUSP (thème, `local_ecousp`, paiements) sont stylées avec Tailwind CSS 3 : jetons du design system dans `tailwind.config.js`, composants réutilisables dans `moodle-plugins/theme/ecousp/tailwind/` (un fichier par composant ou par page), compilés dans une seule feuille `theme/ecousp/style/ecousp.css`. Cette feuille est versionnée : le serveur n'a besoin ni de Node ni d'une étape de compilation. Après une modification des sources ou des gabarits : `npm install` (une fois) puis `npm run build:css`, et commiter la feuille ; le CI vérifie qu'elle est à jour. Ni Bootstrap ni Materialize ne sont utilisés pour nos écrans. Les pages internes de Moodle (administration, éditeur, quiz, fenêtres) gardent le Bootstrap du thème Boost, aux couleurs e-COUSP (`scss/pre.scss`) : le retirer les casserait.
- **Réglages** (Administration > Apparence > Thèmes > e-COUSP) : photo de l'accueil (par exemple une équipe de riposte sur le terrain) et liste des partenaires, un par ligne. Sans photo, une illustration s'affiche ; sans partenaires, le bandeau est masqué.

## Paiements `paygw_ecousp`

Formations payantes par M-Pesa, Orange Money, Airtel Money ou carte bancaire, en mode test par défaut (aucun argent ne circule) et prêtes pour PawaPay (mobile money ; essai possible dans le bac à sable PawaPay, la carte bancaire reste en mode test). Le prix se fixe dans la fiche catalogue de la formation ; l'apprenant paie depuis la fiche de présentation, reçoit un reçu et retrouve ses paiements dans « Mon espace ». Registre des paiements dans Administration du site > Rapports. Détails, passage aux paiements réels et sécurité : [docs/paiements.md](docs/paiements.md). Données d'exemple : `local/ecousp/cli/demo_payments.php`.

## Plugin `local_ecousp`

Ce que contient la version 0.6.0 :

- **Certificats de réussite avec code QR** : délivrés automatiquement quand Moodle marque une formation comme terminée (et rattrapés chaque heure par la tâche « Délivrer les certificats de réussite manquants »). PDF A4 paysage en français avec sous-titres anglais, logo INSP, nom du titulaire, formation, date, durée, signataire, numéro unique (ex. `7KQ2M-XH4PD`) et code QR. L'apprenant reçoit une notification (e-mail et cloche) et retrouve ses certificats dans *Mon espace* (téléchargement, lien de vérification, ajout à LinkedIn).
- **Page publique de vérification** `local/ecousp/verify.php` (lien « Vérifier un certificat » en pied de page) : sans compte, même hors de la RDC ; elle affiche si le certificat est authentique, révoqué ou inconnu, avec le titulaire, la formation et la date. Non indexée par les moteurs de recherche.
- **Registre des certificats** `local/ecousp/certificates.php` (Administration du site > Rapports, capacité `local/ecousp:managecertificates`) : recherche, téléchargement, révocation avec motif interne, rétablissement. Émetteur, nom et fonction du signataire se règlent dans les réglages du plugin.
- **Ouverte à l'international** : le pays est le champ « Pays » standard de Moodle et chacun garde son propre fuseau horaire (préférence Moodle). La province ne concerne que les personnes qui travaillent en RDC.
- **Champs de profil COUSP** (catégorie « COUSP » du profil) : province (liste des 26 provinces, facultative, pour la RDC), organisation (ministère, zone de santé, organisation internationale, partenaire…) et service. Ils apparaissent à l'inscription, dans le profil et dans l'import d'utilisateurs par fichier CSV (`country`, `profile_field_ecouspprovince`, `profile_field_ecousporganisation`, `profile_field_ecouspservice`).
- **Cohortes provinciales** « Province : … » (une par province), remplies automatiquement d'après la province du profil des comptes situés en RDC : à la création du compte, à chaque modification du profil et chaque nuit (tâche planifiée « Synchroniser les cohortes provinciales »). Leurs membres ne se modifient pas à la main. Elles servent par exemple à inscrire toute une province à une formation (méthode d'inscription « Synchronisation des cohortes »).
- **Tableaux de bord** `local/ecousp/dashboard.php`, entrée « Suivi des apprenants » du menu :
  - *global* (responsable pédagogique, capacité `local/ecousp:viewnationalreports`) : chiffres clés, tableau par pays, par province de la RDC, par formation, choix d'un pays ou d'une province ;
  - *provincial* (coordonnateur provincial, rôle attribué au niveau du système) : mêmes chiffres limités à la province de son profil ;
  - chiffres : apprenants, inscriptions, taux de démarrage, taux d'achèvement, apprenants inactifs (seuil réglable, 30 jours par défaut) et en retard (date de fin du cours ou échéance d'une affectation de cohorte dépassée) ;
  - liste des **apprenants à relancer**, téléchargeable en CSV ou Excel.
- **Mon espace** `local/ecousp/espace.php`, dans le menu principal des personnes connectées (il remplace « Tableau de bord » et « Mes cours ») :
  - *Mes apprentissages* : formations en cours avec leur progression, formations terminées, et des suggestions du catalogue tant que l'apprenant n'en suit aucune ;
  - *Espace formateur*, pour les personnes qui enseignent dans au moins une formation ou peuvent en créer : formations animées avec leur état de validation, le nombre d'apprenants et des raccourcis (participants, notes, achèvement, fiche catalogue, validation), bouton « Créer une formation ».
- **Création de compte par e-mail** activée à l'installation et à la mise à jour (réglages Moodle `registerauth` et `authloginviaemail` : on se connecte avec son adresse e-mail, même si elle contient « + » ou une apostrophe). Après le premier profil (nom, prénom), l'apprenant arrive sur *Mon espace*.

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

1. Passerelle de paiement manuel puis prestataire carte et mobile money (mode test).
2. Chaîne vidéo multi-débit (HLS 240p à 720p) et piste audio.
3. Configuration de production : TLS, sauvegardes chiffrées (restic), supervision.
