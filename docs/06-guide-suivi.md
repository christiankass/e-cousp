# 6. Guide du suivi des apprenants

Les tableaux de bord permettent de suivre la participation et l'achèvement des formations, par pays, par province de la RDC et par formation, et de repérer les apprenants à relancer.

Menu du haut : **Suivi des apprenants** (page `local/ecousp/dashboard.php`). Le menu n'apparaît qu'aux personnes qui ont le droit de voir au moins un tableau de bord.

## Qui voit quoi

| Profil | Tableau de bord | Données visibles |
| --- | --- | --- |
| Responsable pédagogique COUSP, gestionnaire | **Global** | Tous les apprenants : vue d'ensemble, par pays, par province, par formation ; choix d'un pays ou d'une province |
| Coordonnateur provincial de formation | **Provincial** | Uniquement les apprenants de la province indiquée **dans son propre profil** |

Un coordonnateur provincial doit donc :

1. avoir le rôle **Coordonnateur provincial de formation** attribué **au niveau du système** (Administration du site > Utilisateurs > Permissions > Attribuer des rôles système) ;
2. avoir sa **province** renseignée dans son profil (catégorie « COUSP »).

Sans province dans le profil, la page l'invite à la renseigner.

## Les chiffres

![Tableau de bord global](images/tableau-global.jpg)

| Indicateur | Définition |
| --- | --- |
| Apprenants | Personnes inscrites comme apprenants à au moins une formation |
| Inscriptions | Nombre total d'inscriptions (une personne inscrite à trois formations compte trois fois) |
| Taux de démarrage | Part des inscriptions où l'apprenant a commencé la formation |
| Taux d'achèvement | Part des inscriptions où la formation est terminée |
| Inactifs | Inscriptions non terminées sans activité depuis le seuil d'inactivité (30 jours par défaut, réglable) |
| En retard | Inscriptions non terminées dont la date de fin de la formation ou l'échéance fixée pour une cohorte est dépassée |

Les tableaux détaillent ces chiffres :

- **par pays** (les apprenants hors de la RDC apparaissent sous leur pays) ;
- **par province** de la RDC (selon la province du profil) ;
- **par formation**.

Un clic sur un pays ou une province ouvre le tableau limité à ce territoire.

![Tableau de bord provincial](images/tableau-provincial.jpg)

## Apprenants à relancer

En bas du tableau de bord, la liste des **apprenants à relancer** : ceux qui sont inactifs ou en retard, avec la formation, le motif, la dernière activité et l'échéance. Elle se **télécharge** (CSV, Excel et autres formats) pour organiser les relances par téléphone, SMS ou e-mail.

## Inscrire une province entière à une formation

Chaque province de la RDC a sa **cohorte** « Province : … », remplie automatiquement d'après le profil des apprenants. Pour inscrire toute une province à une formation :

1. dans la formation : **Participants > Méthodes d'inscription > Ajouter une méthode > Synchronisation des cohortes** ;
2. choisir la cohorte « Province : Nord-Kivu » (par exemple) et le rôle Étudiant.

Les nouvelles personnes de la province sont inscrites automatiquement. Le coordonnateur provincial a le droit d'utiliser les cohortes pour cela s'il est aussi enseignant ou gestionnaire de la formation.

## Régler le seuil d'inactivité

**Administration du site > Plugins > Plugins locaux > e-COUSP > Tableaux de bord > Seuil d'inactivité** (en jours, 30 par défaut).

## Confidentialité

Les tableaux de bord affichent des données personnelles (noms, adresses e-mail, progression). Les capacités qui les ouvrent sont marquées « risque données personnelles ». Les fichiers téléchargés ne doivent servir qu'au suivi de la formation et ne doivent pas être partagés hors des équipes concernées.
