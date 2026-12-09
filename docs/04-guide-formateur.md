# 4. Guide du formateur

Ce guide s'adresse aux personnes qui conçoivent et animent des formations. Il suppose de savoir se connecter et utiliser la plateforme comme apprenant ([guide de l'apprenant](03-guide-apprenant.md)).

Le formateur **n'a jamais accès à l'administration du site**. Tout se fait depuis **Mon espace > Espace formateur** : créer la formation, la remplir, la soumettre à validation, noter les apprenants et leur délivrer le certificat ou le diplôme.

## Devenir formateur

Deux chemins, au choix du COUSP :

1. **La personne en fait la demande.** Avec son compte e-COUSP, elle ouvre **Mon espace** et clique sur **Devenir formateur** (encadré « Enseigner sur e-COUSP » en bas de la page). Elle indique son organisation, sa fonction, ses domaines d'expertise, la formation qu'elle souhaite créer et sa motivation. Le COUSP est prévenu par message ; elle reçoit la réponse par message et par e-mail.
2. **L'administrateur la nomme directement**, par son adresse e-mail (voir le [guide de l'administrateur](07-guide-administrateur.md#formateurs)).

![Formulaire « Devenir formateur »](images/devenir-formateur.jpg)

Une fois acceptée, la personne a le rôle **Formateur e-COUSP** : l'onglet **Espace formateur** et le bouton **Créer une formation** apparaissent dans Mon espace.

## L'espace formateur

![Espace formateur](images/espace-formateur.jpg)

Pour chaque formation animée :

- son **état de validation** (brouillon, en relecture, publiée…) et le nombre d'**apprenants** ;
- **Gérer la formation** : ouvre l'atelier de la formation ;
- des raccourcis : **Participants**, **Apprenants et notes**, **Suivi de l'achèvement**, **Fiche catalogue**, **Validation institutionnelle**.

## Créer une formation

1. **Mon espace > Espace formateur > Créer une formation**.
2. Remplir la fiche : **titre**, **thématique**, **résumé** (affiché dans le catalogue), **photo de couverture** (960 × 600 conseillé), **public cible**, **durée estimée**, **niveau**, **langue**.
3. Choisir le **document délivré** (certificat de réussite ou diplôme) et sa **délivrance** :
   - **Délivré par le formateur, après notation** (par défaut) : vous notez vos apprenants et délivrez vous-même le document ;
   - **Automatique** : le certificat part dès que l'apprenant a lu toutes les leçons obligatoires et réussi tous les quiz obligatoires.
4. **Créer la formation**. Le code de la formation (par exemple `FORM-IEC-2026-01`) est attribué automatiquement.

La formation reste **invisible du catalogue** tant qu'elle n'est pas publiée par le circuit de validation.

## L'atelier de la formation

![Atelier de la formation](images/atelier-formation.jpg)

L'atelier montre la formation module par module :

- **Ajouter un module** : titre et courte introduction (par exemple « Module 1 : Confirmer l'alerte ») ;
- dans chaque module, **Ajouter :**

| Type | Ce que vous saisissez | Achèvement si « Obligatoire » |
| --- | --- | --- |
| **Leçon** | Le texte, mis en forme dans l'éditeur (titres, listes, tableaux, images) | L'apprenant l'a ouverte |
| **Vidéo** | L'adresse YouTube ou Vimeo et des notes : la vidéo est lue dans la plateforme | L'apprenant l'a ouverte |
| **Document** | Un fichier (PDF de préférence, 50 Mo au plus) | L'apprenant l'a ouvert |
| **Quiz** | Les questions à choix multiple, une par une (énoncé, 2 à 4 réponses, la bonne réponse, une explication), la note de réussite et le nombre de tentatives | L'apprenant l'a réussi |
| **Devoir** | Les consignes, la date limite et le barème ; l'apprenant rend un texte ou des fichiers | L'apprenant l'a rendu |
| **Lien** | Une adresse externe (site de l'OMS, guide en ligne) | Facultatif par défaut |

![Créer un quiz](images/creer-quiz.jpg)

Chaque élément se **modifie** ou se **supprime** depuis l'atelier. Pour un quiz, **Questions** ouvre l'éditeur de questions de Moodle (autres types de questions, banque de questions). Pour un devoir, **Corriger** ouvre la correction.

L'achèvement de la formation est réglé tout seul : la formation est terminée quand tous les éléments **Obligatoires** sont faits. Il n'y a rien à paramétrer.

Règles de contenu : études de cas fictives, aucune donnée de patient, sources citées. Les blocs de mise en forme des leçons sont listés dans [contenus.md](contenus.md#leçons-html).

### Formations en fichiers

Les cours de référence du COUSP peuvent aussi être écrits en fichiers et importés par une commande (format `course.json`, leçons HTML, quiz GIFT, commande `import_courses.php`) : voir [contenus.md](contenus.md). Cette méthode est réservée à l'équipe technique.

## Noter les apprenants et délivrer le certificat ou le diplôme

Depuis l'atelier ou l'espace formateur : **Apprenants et notes**.

![Apprenants et notes](images/apprenants-notes.jpg)

Pour chaque apprenant : sa **progression**, ses **résultats** aux quiz et devoirs (en vert s'il atteint la note de réussite, en rouge sinon), la **note du formateur** sur 20, la **note finale** de la formation et l'état de son document.

1. Saisir les **notes du formateur** et **Enregistrer les notes**. Elles sont aussi dans le carnet de notes de Moodle (élément « Note du formateur »).
2. **Délivrer** : le certificat ou le diplôme est créé avec un numéro unique et un code QR. La note imprimée est votre note sur 20 ; sans note de votre part, c'est la note finale de la formation. L'apprenant est prévenu et le retrouve dans **Mon espace > Mes certificats**.
3. En cas d'erreur, **Révoquer** (motif obligatoire) puis délivrer de nouveau : un nouveau numéro est attribué.

![Diplôme délivré par le formateur](images/diplome.jpg)

Le document porte deux signatures : le coordonnateur du COUSP et le formateur. N'importe qui peut en vérifier l'authenticité en scannant le code QR.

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

1. Dans l'atelier : **Soumettre à validation**, avec un message facultatif pour les relecteurs (ou menu de la formation : **Plus > Validation institutionnelle**).
2. Pendant la validation, le contenu ne peut plus être modifié.
3. Suivre l'état dans l'espace formateur. En cas de refus, le commentaire du relecteur indique quoi corriger : la formation revient en brouillon, il suffit de corriger et de soumettre à nouveau.

Après publication, pour modifier une formation en profondeur, **Lancer une révision** (commentaire obligatoire) : elle repasse en brouillon et refait le circuit. Le détail est dans le [guide de la validation](05-guide-validation.md).

## Inscrire et suivre ses apprenants

- **Participants > Inscrire des utilisateurs** : inscription individuelle.
- **Méthode d'inscription « Synchronisation des cohortes »** : inscrit d'un coup toute une province (cohorte « Province : Nord-Kivu », par exemple). Les nouveaux membres de la cohorte sont inscrits automatiquement.
- **Achèvement** (raccourci de l'espace formateur) : qui a terminé quoi.
- **Apprenants et notes** : résultats aux quiz et devoirs, note du formateur, certificats et diplômes.

Pour un suivi par province ou par pays, voir le [guide du suivi](06-guide-suivi.md) (réservé aux coordonnateurs et au responsable pédagogique).
