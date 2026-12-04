# 4. Guide du formateur

Ce guide s'adresse aux personnes qui conçoivent et animent des formations. Il suppose de savoir se connecter et utiliser la plateforme comme apprenant ([guide de l'apprenant](03-guide-apprenant.md)).

Pour devenir formateur, un administrateur vous attribue le rôle **Enseignant** dans une formation, ou le droit de créer des formations dans une catégorie.

## L'espace formateur

Dans **Mon espace**, l'onglet **Espace formateur** apparaît dès que vous enseignez dans au moins une formation ou pouvez en créer.

![Espace formateur](images/espace-formateur.jpg)

Pour chaque formation animée :

- son **état de validation** (brouillon, en relecture, publiée…) ;
- le **nombre d'apprenants** ;
- des raccourcis : **Participants**, **Notes**, **Achèvement** (progression de chaque apprenant), **Fiche catalogue**, **Validation**, **Modifier le contenu**.

En haut de l'espace : **Créer une formation** et, si des formations attendent votre action, **Formations à valider**.

## Deux façons de produire une formation

| Méthode | Quand l'utiliser |
| --- | --- |
| **Dans Moodle**, avec l'éditeur de cours | Formation animée par un formateur, contenus qui évoluent souvent, devoirs, forums, classes virtuelles |
| **En fichiers**, importés par une commande | Cours de référence du COUSP, relus comme du texte et reconstruits à l'identique sur chaque installation |

La méthode en fichiers est décrite dans [contenus.md](contenus.md) (format `course.json`, leçons HTML, quiz GIFT, commande `import_courses.php`). Le reste de ce guide suit la méthode dans Moodle.

## Créer une formation dans Moodle

1. **Mon espace > Espace formateur > Créer une formation**.
2. Renseigner le **nom complet**, le **nom abrégé** (code, par exemple `COUSP-SIMR-201`), la **catégorie** (thématique), le **résumé** (affiché dans le catalogue) et l'**image** du cours (960 × 600 conseillé ; sans image, une couverture de couleur est générée).
3. Dans **Achèvement**, activer le suivi d'achèvement : il est indispensable pour le certificat.
4. Enregistrer, puis activer le **mode édition** pour ajouter les sections (modules) et les activités.

La formation reste **invisible du catalogue** tant qu'elle n'est pas publiée par le circuit de validation.

### Activités conseillées

| Activité Moodle | Usage COUSP |
| --- | --- |
| Page | Leçon (700 à 1 200 mots, lisible sur téléphone) |
| Test (quiz) | Quiz de module, évaluation finale ; ajouter une explication à chaque question |
| Fichier, URL | Documents de référence, sources |
| Devoir | Production à rendre, corrigée par le formateur |
| Forum | Échanges entre apprenants |
| SCORM | Modules produits avec un outil auteur (à tester : Moodle ne gère qu'une partie du séquencement SCORM 2004) |

Les blocs de mise en forme des leçons (objectifs, remarque, à retenir, sources…) sont listés dans [contenus.md](contenus.md#leçons-html). Règles de contenu : études de cas fictives, aucune donnée de patient, sources citées.

### Achèvement et certificat

Le certificat est délivré quand Moodle marque la formation comme **terminée**. Il faut donc :

1. pour chaque activité qui compte, régler **Achèvement d'activité** (par exemple « afficher » pour une page, « note de passage » pour un quiz) ;
2. dans **Plus > Achèvement de cours**, exiger l'achèvement de ces activités.

Ne pas rendre obligatoires les sources et liens utiles.

## La fiche catalogue

Menu de la formation : **Plus > Fiche catalogue**. Ces informations apparaissent dans le catalogue une fois la formation publiée.

![Fiche catalogue](images/fiche-catalogue.jpg)

| Champ | Valeurs |
| --- | --- |
| Langue | Français, anglais, ou français et anglais |
| Accès | **Gratuite** (visible et ouverte à tous), **Payante** (inscription après paiement), **Mixte** (gratuite pour le personnel interne inscrit par le COUSP, payante pour les externes), **Réservée** (visible seulement des inscrits) |
| Format | En ligne, mixte, classe virtuelle, présentiel complémentaire |
| Niveau | Débutant, intermédiaire, avancé |
| Confidentialité | Public, interne, restreint |
| Prix | Montant et devise (USD ou CDF), seulement pour Payante et Mixte |
| Durée estimée | En minutes, heures ou jours ; imprimée sur le certificat |
| Public cible | Texte libre, affiché sur la fiche de présentation |

### Fixer le prix

Choisir l'accès **Payante** ou **Mixte**, saisir le montant et la devise, enregistrer. La plateforme ajoute alors la méthode d'inscription « Inscription après paiement » :

- **Payante** : l'auto-inscription gratuite est désactivée ; seuls les apprenants qui ont payé sont inscrits ;
- **Mixte** : le paiement s'ajoute aux autres méthodes, qui restent actives.

Repasser en **Gratuite** ou **Réservée** désactive le paiement. Le détail est dans [paiements.md](paiements.md).

## Soumettre à validation

Toute formation passe par le **circuit de validation institutionnelle** avant d'être publiée.

1. Menu de la formation : **Plus > Validation institutionnelle**.
2. **Soumettre à validation**, avec un commentaire facultatif pour les relecteurs.
3. Suivre l'état dans l'espace formateur. En cas de refus, le commentaire du relecteur indique quoi corriger : la formation revient en brouillon, il suffit de corriger et de soumettre à nouveau.

Après publication, pour modifier une formation en profondeur, **Lancer une révision** (commentaire obligatoire) : elle repasse en brouillon et refait le circuit. Le détail est dans le [guide de la validation](05-guide-validation.md).

## Inscrire et suivre ses apprenants

- **Participants > Inscrire des utilisateurs** : inscription individuelle.
- **Méthode d'inscription « Synchronisation des cohortes »** : inscrit d'un coup toute une province (cohorte « Province : Nord-Kivu », par exemple). Les nouveaux membres de la cohorte sont inscrits automatiquement.
- **Achèvement** (raccourci de l'espace formateur) : qui a terminé quoi.
- **Notes** : résultats aux quiz et devoirs.

Pour un suivi par province ou par pays, voir le [guide du suivi](06-guide-suivi.md) (réservé aux coordonnateurs et au responsable pédagogique).
