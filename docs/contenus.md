# Contenus de formation

Les cours du COUSP sont rédigés sous forme de fichiers, dans `moodle-plugins/local/ecousp/courses/`, puis importés dans Moodle par une commande. Ce fonctionnement permet de relire les contenus comme du texte, de suivre chaque correction dans l'historique Git et de reconstruire les cours à l'identique sur n'importe quelle installation (poste de test, préproduction, production).

## Catalogue de départ

| Code | Cours | État | Accès |
| --- | --- | --- | --- |
| `COUSP-SGI-101` | Le COUSP et le Système de gestion des incidents : les fondamentaux | Complet, publié | Gratuit |
| `COUSP-RSI-101` | Le Règlement sanitaire international (2005) : l'essentiel | Complet, publié | 10 $US |
| `COUSP-SIMR-201` | Surveillance intégrée de la maladie et riposte (SIMR) | Plan, brouillon | Gratuit |
| `COUSP-CHOL-201` | Riposte aux flambées de choléra | Plan, brouillon | Gratuit |
| `COUSP-FHV-201` | Maladie à virus Ebola et mpox : préparation et riposte | Plan, brouillon | Gratuit |
| `COUSP-CREC-201` | Communication sur les risques et engagement communautaire | Plan, brouillon | Gratuit |

Les deux cours complets comptent cinq modules (une leçon et un quiz chacun), une évaluation finale de 15 questions et une page de sources. Ils s'appuient uniquement sur des documents publics de l'OMS, cités à la fin de chaque leçon. Les cours en brouillon contiennent le plan, les référentiels à utiliser et restent invisibles dans le catalogue.

Le prix du cours RSI (10 $US) est une proposition : il se change dans `course.json` (voir plus bas), puis avec `--update`.

## Importer les cours

```bash
# Voir les cours disponibles et ceux déjà importés
docker compose exec --user www-data php php local/ecousp/cli/import_courses.php --list

# Importer tous les cours qui ne sont pas encore sur la plateforme
docker compose exec --user www-data php php local/ecousp/cli/import_courses.php

# Un seul cours
docker compose exec --user www-data php php local/ecousp/cli/import_courses.php --course=COUSP-SGI-101

# Après une correction des fichiers : mettre à jour les cours déjà importés
docker compose exec --user www-data php php local/ecousp/cli/import_courses.php --update
```

Relancer la commande ne crée jamais de doublon : chaque cours est reconnu par son code, chaque activité par son identifiant (`idnumber`).

Avec `--update`, la commande réécrit le résumé, les sections, les leçons et les réglages des quiz. Pour ne jamais fausser des résultats déjà obtenus :

- les questions d'un quiz ne sont remplacées que si personne n'a encore tenté ce quiz ;
- les conditions d'achèvement du cours ne sont modifiées que si personne ne l'a encore terminé.

Les cours se construisent au-dessus des fonctions existantes :

- **Certificats** : un cours est achevé quand toutes les leçons sont lues et tous les quiz réussis ; le certificat avec code QR est alors délivré automatiquement par la tâche planifiée de Moodle.
- **Paiements** : un cours `paid` reçoit son prix et l'inscription après paiement (mobile money ou carte) ; l'auto-inscription gratuite est désactivée. Il faut que le moyen de paiement `paygw_ecousp` soit installé.
- **Circuit de validation** : un cours `published` passe directement à l'état publié (l'import vaut validation, avec la mention « Import du contenu pédagogique » dans l'historique) ; un cours `draft` reste en brouillon et suit le circuit habituel.

## Structure d'un dossier de cours

```
courses/cousp-sgi-101/
  course.json              Fiche du cours, sections et activités
  couverture.jpg           Photo du catalogue (960 × 600 conseillé)
  00-presentation.html     Leçons en HTML
  01-lecon.html
  01-quiz.gift             Quiz au format GIFT
  ...
```

### course.json

```json
{
    "shortname": "COUSP-SGI-101",
    "idnumber": "ecousp-sgi-101",
    "fullname": "Titre du cours",
    "category": "Gestion des incidents",
    "status": "published",
    "lang": "fr",
    "image": "couverture.jpg",
    "summary": "<p>Résumé affiché dans le catalogue.</p>",
    "catalogue": {
        "access": "free",
        "languages": "fr",
        "modality": "online",
        "difficulty": "beginner",
        "hours": 6,
        "audience": "Public cible."
    },
    "price": {"amount": 10, "currency": "USD"},
    "sections": [
        {
            "name": "Module 1 : Titre",
            "summary": "<p>Une phrase de présentation.</p>",
            "activities": [
                {"type": "page", "idnumber": "sgi-01-lecon", "name": "Leçon 1 : Titre", "file": "01-lecon.html"},
                {"type": "quiz", "idnumber": "sgi-01-quiz", "name": "Quiz du module 1", "gift": "01-quiz.gift", "passpercent": 60},
                {"type": "url", "idnumber": "sgi-01-lien", "name": "Lien utile", "url": "https://www.who.int/", "required": false}
            ]
        }
    ]
}
```

| Champ | Valeurs |
| --- | --- |
| `status` | `published` (publié dans le catalogue) ou `draft` (brouillon, invisible) |
| `access` | `free`, `paid`, `mixed`, `private` |
| `difficulty` | `beginner`, `intermediate`, `advanced` |
| `modality` | `online`, `blended`, `virtualclass` |
| `price` | seulement pour `paid` ou `mixed` ; `currency` : `USD` ou `CDF` |
| Activité `page` | `file` : fichier HTML de la leçon |
| Activité `quiz` | `gift`, `passpercent` (seuil, 70 par défaut), `attempts` (0 = illimité), `timelimitminutes`, `questionsperpage`, `intro` |
| Activité `url` | `url` |
| `required` | `false` pour une activité qui ne compte pas dans l'achèvement (sources, liens) |

La première section du tableau est la section d'accueil du cours ; les suivantes sont les modules.

Les `idnumber` ne doivent jamais changer une fois le cours importé en production : c'est par eux que `--update` retrouve les activités.

### Leçons (HTML)

Les leçons utilisent quelques blocs mis en forme par la feuille de style de la plateforme :

| Bloc | Usage |
| --- | --- |
| `<div class="ecousp-lesson">` | Enveloppe de toute la leçon |
| `<p class="ecousp-lesson-lead">` | Phrase d'introduction |
| `<div class="ecousp-objectives">` | Objectifs de la leçon |
| `<div class="ecousp-note">` | Remarque, mise en garde |
| `<p class="ecousp-callout">` | Règle à retenir absolument |
| `<table class="ecousp-lesson-table">` | Tableau (défile horizontalement sur téléphone) |
| `<div class="ecousp-keypoints">` | « À retenir », en fin de leçon |
| `<div class="ecousp-sources">` | Sources citées |

Règles de rédaction :

- une leçon par module, de 700 à 1 200 mots, lisible sur téléphone ;
- citer chaque source (auteur, titre, année, lien) à la fin de la leçon ;
- études de cas toujours **fictives** : noms de lieux inventés, aucune donnée réelle de patient ;
- le texte officiel (RSI, guides OMS, plans du COUSP) prime sur le cours : le dire quand c'est utile.

### Quiz (GIFT)

Le format GIFT est un format texte de Moodle ([documentation](https://docs.moodle.org/fr/Format_GIFT)). Exemples :

```
::Q1 Titre court::Texte de la question ?{
=bonne réponse
~mauvaise réponse
~autre mauvaise réponse
####Explication affichée après la soumission.
}

::Q2 Vrai ou faux::Affirmation.{TRUE
####Explication.
}

::Q3 Plusieurs réponses::Question ? (plusieurs réponses){
~%50%bonne réponse 1
~%50%bonne réponse 2
~%-100%mauvaise réponse
}

::Q4 Association::Associez.{
=élément 1 -> réponse 1
=élément 2 -> réponse 2
=élément 3 -> réponse 3
}
```

Les caractères `~ = # { }` doivent être précédés d'une barre oblique inverse (`\=`) s'ils apparaissent dans le texte. Chaque question porte une explication (`####`) : elle s'affiche après la soumission et fait du quiz un outil d'apprentissage.

## Vérifier avant de livrer

Le test automatique `local/ecousp/tests/course_importer_test.php` importe tous les cours du dossier : une erreur de syntaxe dans un `course.json` ou un fichier GIFT fait échouer les contrôles automatiques de GitHub avant la fusion.
