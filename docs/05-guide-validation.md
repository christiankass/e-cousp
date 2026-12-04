# 5. Guide de la validation institutionnelle

Aucune formation n'apparaît dans le catalogue sans avoir été relue et approuvée. Ce guide décrit le circuit, qui intervient à chaque étape et comment utiliser les écrans de validation.

## Le circuit

```
Brouillon ─▶ En attente de relecture ─▶ En attente de validation ─▶ En attente ─▶ Approuvée ─▶ Publiée ─▶ Archivée
             scientifique                 pédagogique                d'approbation
                                                                     institutionnelle
```

| État | Signification | Visible dans le catalogue |
| --- | --- | --- |
| Brouillon | En cours de rédaction par le formateur | Non |
| En attente de relecture scientifique | Soumise, attend le relecteur | Non |
| En attente de validation pédagogique | Relue, attend le responsable pédagogique | Non |
| En attente d'approbation institutionnelle | Validée, attend l'approbation au nom de l'institution | Non |
| Approuvée, prête à publier | Approuvée, pas encore mise en ligne | Non |
| Publiée | Ouverte aux apprenants | **Oui** |
| Archivée | Retirée, historique conservé | Non |

La publication rend le cours visible ; l'archivage le masque. Les apprenants déjà inscrits à une formation archivée gardent leurs certificats.

## Qui fait quoi

| Action | Depuis l'état | Vers l'état | Qui | Commentaire |
| --- | --- | --- | --- | --- |
| Soumettre à validation | Brouillon | Relecture scientifique | Formateur | Facultatif |
| Accepter la relecture scientifique | Relecture scientifique | Validation pédagogique | Relecteur scientifique | Facultatif |
| Refuser à la relecture scientifique | Relecture scientifique | Brouillon | Relecteur scientifique | **Obligatoire** |
| Valider sur le plan pédagogique | Validation pédagogique | Approbation | Responsable pédagogique | Facultatif |
| Refuser à la validation pédagogique | Validation pédagogique | Brouillon | Responsable pédagogique | **Obligatoire** |
| Approuver au nom de l'institution | Approbation | Approuvée | Responsable pédagogique ou gestionnaire | Facultatif |
| Refuser à l'approbation institutionnelle | Approbation | Brouillon | Responsable pédagogique ou gestionnaire | **Obligatoire** |
| Publier | Approuvée | Publiée | Responsable pédagogique ou gestionnaire | Facultatif |
| Lancer une révision | Publiée | Brouillon | Formateur | **Obligatoire** |
| Archiver | Publiée | Archivée | Responsable pédagogique ou gestionnaire | **Obligatoire** |
| Restaurer en brouillon | Archivée | Brouillon | Responsable pédagogique ou gestionnaire | **Obligatoire** |

Chaque action est protégée par une capacité Moodle (`local/ecousp:submitforreview`, `review`, `validate`, `approve`) : la liste complète est dans la [référence technique](08-reference-technique.md#capacités). Chaque action est **historisée** : qui, quand, de quel état vers quel état, avec quel commentaire.

Les cours importés depuis les fichiers du dépôt avec l'état `published` passent directement à « Publiée » ; l'historique porte la mention « Import du contenu pédagogique » (voir [contenus.md](contenus.md)).

## Les rôles à attribuer

| Rôle | Où l'attribuer | Effet |
| --- | --- | --- |
| Relecteur scientifique | Dans une catégorie (toutes ses formations) ou une formation | Voit les formations, même masquées, et peut accepter ou refuser la relecture |
| Responsable pédagogique COUSP | Au niveau du site (toutes les formations) ou d'une catégorie | Relit, valide, approuve, publie, archive ; voit aussi les tableaux de bord |
| Enseignant | Dans la formation | Soumet et lance les révisions |

L'attribution se fait dans **Administration du site > Utilisateurs > Permissions > Attribuer des rôles système** (niveau site) ou dans **Catégorie > Attribuer des rôles** (niveau catégorie). Voir le [guide de l'administrateur](07-guide-administrateur.md#rôles).

## Les écrans

### Formations à valider

**Mon espace > Formations à valider** (page `local/ecousp/queue.php`) liste les formations qui attendent **votre** action, d'après votre rôle : un relecteur voit les formations en attente de relecture, le responsable pédagogique celles en attente de validation et d'approbation.

![Formations à valider](images/file-attente.jpg)

*Les deux captures de cette page datent d'avant le thème e‑COUSP : les écrans actuels ont la même structure avec l'apparence institutionnelle.*

### Validation institutionnelle d'une formation

Dans la formation : **Plus > Validation institutionnelle** (page `local/ecousp/review.php`).

![Écran de validation](images/validation.jpg)

On y trouve :

- l'**état** actuel ;
- les **actions permises** pour vous dans cet état (les autres n'apparaissent pas) ;
- le **commentaire** à joindre ;
- l'**historique** complet des étapes.

Un refus sans commentaire est bloqué avec un message : le commentaire doit expliquer au formateur quoi corriger.

## Bonnes pratiques

- **Relecture scientifique** : exactitude par rapport aux textes de référence (RSI, guides OMS, procédures du COUSP), sources citées, études de cas fictives, aucune donnée réelle de patient.
- **Validation pédagogique** : objectifs clairs, leçons lisibles sur téléphone, quiz avec explications, seuils de réussite cohérents, achèvement bien réglé (sinon pas de certificat), fiche catalogue complète (durée, public, prix).
- **Approbation** : adéquation avec les priorités du COUSP, prix validé, confidentialité correcte.
- **Commentaires** : précis et actionnables (« Module 3 : remplacer la définition de cas par celle du guide SIMR 2019, p. 42 »).
