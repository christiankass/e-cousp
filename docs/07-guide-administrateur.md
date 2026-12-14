# 7. Guide de l'administrateur

Ce guide couvre les réglages et les tâches courantes de l'administration de e‑COUSP RDC. Il distingue l'**administrateur fonctionnel** (rôle Gestionnaire : comptes, cohortes, certificats, paiements) et l'**administrateur technique** (administrateur du site : réglages, plugins, mises à jour). L'installation elle-même est décrite dans [Installation et démarrage local](02-installation.md).

## Où se trouvent les réglages COUSP

| Réglage | Chemin |
| --- | --- |
| Plugin e-COUSP (paiements, tableaux de bord, certificats) | Administration du site > Plugins > Plugins locaux > e-COUSP |
| Thème (photo d'accueil, partenaires) | Administration du site > Apparence > Thèmes > e-COUSP |
| Compte et prestataire de paiement | Administration du site > Généralités > Paiements > Comptes de paiement |
| Registre des certificats | Administration du site > Rapports > Registre des certificats |
| Registre des paiements | Administration du site > Rapports > Registre des paiements |
| Tâches planifiées | Administration du site > Serveur > Tâches > Tâches planifiées |

### Réglages du plugin e-COUSP

| Section | Réglage | Défaut | Effet |
| --- | --- | --- | --- |
| Paiements | Activer les paiements réels | Décoché | Tant qu'il est décoché, seul le mode test (et le bac à sable PawaPay) est utilisable. À cocher seulement après la validation juridique et fiscale du COUSP |
| Paiements | Devises | `USD,CDF` | Devises proposées dans la fiche catalogue |
| Tableaux de bord | Seuil d'inactivité | 30 jours | Au-delà, un apprenant sans activité figure parmi les apprenants à relancer |
| Certificats | Organisme émetteur | Institut national de santé publique (INSP)… | Imprimé en haut du certificat ; première ligne en gras |
| Certificats | Nom du signataire | Christian Ngandu | Imprimé sous la ligne de signature ; vide = fonction seule |
| Certificats | Fonction du signataire | Coordonnateur du COUSP, INSP | Imprimée sous le nom |

Un changement de signataire ne s'applique qu'aux certificats délivrés **après** le changement.

### Réglages du thème

| Réglage | Effet |
| --- | --- |
| Photo de la page d'accueil | Photo à côté du titre (paysage ou carrée, 1 000 px de large au moins). Sans photo, une photo d'agente de santé communautaire fournie avec le thème s'affiche |
| Partenaires | Noms affichés dans le bandeau « En partenariat avec », un par ligne. Vide = bandeau masqué |

Le logo de l'INSP est fourni avec le thème (`moodle-plugins/theme/ecousp/pix/logo.jpg`). Les couleurs, la typographie et les composants suivent [DESIGN.md](DESIGN.md).

## Comptes utilisateurs

### Création de compte par les apprenants

La création de compte par e-mail est activée à l'installation (formulaire court : l'adresse e-mail sert d'identifiant). Chaque compte doit être confirmé par le lien reçu par e-mail. Un changement d'adresse doit aussi être confirmé.

Pour la désactiver (plateforme fermée) : Administration du site > Plugins > Authentification > Gérer l'authentification > Inscription autonome : « Désactivé ».

### Import de comptes en masse (CSV)

**Administration du site > Utilisateurs > Comptes > Importer des utilisateurs**. En plus des colonnes standards de Moodle (`username`, `firstname`, `lastname`, `email`, `password`…), le fichier peut contenir :

| Colonne | Contenu |
| --- | --- |
| `country` | Code pays ISO à deux lettres (`CD` pour la RDC, `SN`, `FR`…) |
| `profile_field_ecouspprovince` | Code de province (RDC uniquement) |
| `profile_field_ecousporganisation` | Organisation |
| `profile_field_ecouspservice` | Service |

Les comptes importés avec une province en RDC rejoignent automatiquement la cohorte de leur province.

> **Province d'un coordonnateur provincial (sécurité).** Le tableau de bord d'un coordonnateur montre la province **fixée par un administrateur** : celle du profil au moment où l'administrateur crée ou modifie le compte, ou lui attribue le rôle. Si le coordonnateur change lui-même la province de son profil, son tableau de bord ne change pas (sinon il pourrait voir les apprenants d'une autre province). Pour changer la province d'un coordonnateur : *Administration du site > Utilisateurs > Parcourir la liste*, modifier son profil et enregistrer.

### Champs de profil COUSP

Catégorie « COUSP » du profil, créée à l'installation : **province** (liste des 26 provinces, facultative), **organisation**, **service**. Ils apparaissent à l'inscription et dans le profil. Le **pays** est le champ standard de Moodle ; la province ne concerne que les comptes dont le pays est la RDC.

## Rôles

Les rôles COUSP sont créés à l'installation. Correspondance complète des profils : [architecture.md](architecture.md#correspondance-des-profils).

| Rôle | Nom court | Où l'attribuer | Pour |
| --- | --- | --- | --- |
| Relecteur scientifique | `ecousp_reviewer` | Catégorie ou formation | Relecture des formations soumises |
| Coordonnateur provincial de formation | `ecousp_provcoordinator` | **Système** (la province est celle que l'administrateur a mise dans son profil, voir ci-dessous) | Tableau de bord provincial |
| Responsable pédagogique COUSP | `ecousp_pedagogicallead` | Système ou catégorie | Validation, approbation, publication, tableau de bord global |
| Formateur e-COUSP | `ecousp_trainer` | **Système** (donné par la page Formateurs) | Crée ses formations depuis Mon espace, sans accès à l'administration |
| Enseignant | `editingteacher` | Formation | Formateur d'une formation (donné automatiquement à celui qui la crée) |
| Gestionnaire | `manager` | Système | Administrateur fonctionnel : a toutes les capacités COUSP |

Attribuer un rôle système : **Administration du site > Utilisateurs > Permissions > Attribuer des rôles système**. Attribuer un rôle de catégorie : dans la catégorie de cours, **Plus > Attribuer des rôles**.

### Formateurs

Les formateurs n'ont **pas** accès à l'administration. Page **Demandes de formateur** : Administration du site > Utilisateurs > Comptes > Demandes de formateur, ou bouton **Demandes de formateur** dans l'espace formateur des gestionnaires et responsables pédagogiques (capacité `local/ecousp:managetrainers`).

![Demandes de formateur](images/demandes-formateur.jpg)

- **Demandes en attente** : accepter (message facultatif) ou refuser (motif obligatoire, envoyé à la personne, qui peut redemander).
- **Nommer formateur** : saisir l'adresse e-mail d'un compte existant ; la personne devient formateur tout de suite et reçoit un message.
- **Retirer le rôle** (motif obligatoire) : la personne ne peut plus créer de formation ; ses formations restent en place.

Un formateur crée des formations dans toutes les thématiques. Elles restent masquées jusqu'à leur publication par le circuit de validation, et leur contenu est verrouillé pendant la validation.

### Sécurité des comptes à privilèges

- Imposer l'**authentification à deux facteurs** (`tool_mfa`, intégré à Moodle) aux relecteurs, responsables pédagogiques, coordonnateurs, gestionnaires et administrateurs : Administration du site > Plugins > Authentification > Gérer la MFA.
- Politique de mot de passe appliquée à l'installation : 10 caractères au moins, mélange de caractères, verrouillage du compte après 5 échecs.
- Garder un nombre minimal d'administrateurs du site.

## Cohortes provinciales

Une cohorte « Province : … » par province (identifiant `ecousp_prov_CODE`), créée et tenue à jour par la plateforme :

- à la création du compte et à chaque modification du profil ;
- chaque nuit (tâche « Synchroniser les cohortes provinciales », vers 2 h).

**Ne pas modifier leurs membres à la main** : la synchronisation suivante annulerait le changement. Pour changer la province d'une personne, modifier son profil. Usage : inscription de toute une province à une formation (méthode « Synchronisation des cohortes », voir le [guide du suivi](06-guide-suivi.md#inscrire-une-province-entière-à-une-formation)).

## Certificats

### Délivrance

Selon la fiche de chaque formation : **automatique** dès que Moodle marque la formation comme terminée (cours importés, réglage par défaut des anciens cours), ou **par le formateur** depuis la page Apprenants et notes, avec la note et le nom du formateur imprimés (certificat de réussite ou diplôme). Dans le second cas, l'achèvement ne délivre rien tout seul. Une tâche planifiée (« Délivrer les certificats de réussite manquants », chaque heure) rattrape les oublis, par exemple si l'achèvement a été calculé pendant une coupure. L'apprenant est notifié par e-mail et dans la cloche.

### Registre des certificats

**Administration du site > Rapports > Registre des certificats** (capacité `local/ecousp:managecertificates`, donnée aux gestionnaires).

![Registre des certificats](images/registre-certificats.jpg)

- **Rechercher** par nom, formation ou numéro ;
- **Télécharger** le PDF d'un certificat ;
- **Révoquer** un certificat (fraude, erreur de nom…) : motif obligatoire, conservé en interne. La page publique de vérification affiche alors « Certificat révoqué » avec la date ;
- **Rétablir** un certificat révoqué.

La page publique de vérification est `local/ecousp/verify.php` (lien « Vérifier un certificat » en pied de page). Elle n'est pas indexée par les moteurs de recherche.

## Paiements

Le fonctionnement complet, le passage aux paiements réels avec **PawaPay** et les règles de sécurité sont dans [paiements.md](paiements.md). En résumé :

- le compte de paiement **« COUSP : paiements des formations »** est créé à l'installation avec le moyen « Mobile money et carte e-COUSP » en **mode test** ;
- le réglage **Prestataire** de ce moyen propose « Mode test (simulation) », « PawaPay – bac à sable (sandbox) » (vraie API de test de PawaPay, aucun argent ne circule) et « PawaPay (paiements réels) », qui reste bloqué tant que « Activer les paiements réels » n'est pas coché ;
- PawaPay ne traite que le **mobile money** (M-Pesa, Orange Money, Airtel Money) ; l'option carte bancaire n'existe qu'en mode test, les vraies cartes demanderont plus tard un second prestataire ;
- le prix de chaque formation se fixe dans sa **fiche catalogue** ([guide du formateur](04-guide-formateur.md#fixer-le-prix)).

### Registre des paiements

**Administration du site > Rapports > Registre des paiements** (capacité `paygw/ecousp:viewtransactions`).

![Registre des paiements](images/registre-paiements.jpg)

Totaux encaissés par devise (paiements réels et de test séparés), filtres par statut (payé, en attente, refusé, annulé) et par moyen, recherche par apprenant, formation ou référence, export CSV et Excel, accès au reçu de chaque paiement.

Une tâche planifiée vérifie toutes les 10 minutes les paiements en attente et annule ceux abandonnés depuis plus de 24 heures.

## E-mails

Par défaut, en local, tous les e-mails sont capturés par **Mailpit** (http://localhost:8025). Pour envoyer de vrais e-mails (Gmail pour un essai, serveur de l'institution ou service d'envoi en production) : [email.md](email.md). Tester l'envoi :

```powershell
docker compose exec --user www-data php php local/ecousp/cli/test_email.php --to=votre.adresse@exemple.org
```

## Tâches planifiées

Le service `cron` les exécute en continu. Tâches propres au COUSP :

| Tâche | Fréquence | Rôle |
| --- | --- | --- |
| Synchroniser les cohortes provinciales | Chaque nuit vers 2 h | Remet chaque compte de la RDC dans la cohorte de sa province |
| Délivrer les certificats de réussite manquants | Chaque heure | Délivre les certificats des formations terminées qui n'en ont pas |
| Vérifier les paiements en attente | Toutes les 10 minutes | Relit l'état des paiements en attente, annule ceux abandonnés depuis 24 h |

Si les certificats ou les e-mails n'arrivent plus, vérifier d'abord que le service `cron` tourne (`docker compose ps`) et regarder **Administration du site > Serveur > Tâches > Tâches planifiées** (colonne « Dernière exécution »).

## Contenus

- Importer ou mettre à jour les cours du COUSP : [contenus.md](contenus.md).
- Données de démonstration (postes de test uniquement) : [Installation](02-installation.md#7-facultatif-données-de-démonstration). **Ne jamais lancer les scripts `demo*.php` en production** : ils créent des comptes avec un mot de passe connu.

## Vie privée et données personnelles

Les trois plugins déclarent leurs données à l'API de confidentialité de Moodle. Les demandes d'export ou de suppression se traitent dans **Administration du site > Utilisateurs > Confidentialité et politiques > Demandes de données**. Rappel : la plateforme ne doit jamais contenir de données de patients ni de listes nominatives de cas.

Le journal d'audit (`local_ecousp_audit`) garde une trace non modifiable des actions de validation et des actions financières.

## Mises à jour

Procédure complète : [Installation > Mettre à jour](02-installation.md#mettre-à-jour-après-une-nouvelle-version). Moodle 4.5 LTS reçoit des correctifs de sécurité jusqu'en octobre 2027 : pour récupérer les derniers correctifs de la branche `MOODLE_405_STABLE`, reconstruire l'image sans cache (`docker compose build --no-cache php web`, puis `docker compose up -d` et `upgrade.php`).
