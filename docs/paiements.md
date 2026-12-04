# Paiements des formations

Les formations payantes se paient par **mobile money** (M-Pesa, Orange Money, Airtel Money), via le prestataire PawaPay pour les paiements réels. La **carte bancaire** (Visa, Mastercard) existe en mode test ; PawaPay ne la traite pas, voir plus bas. Les formations gratuites restent gratuites : rien ne change pour elles.

Le paiement passe par le plugin `paygw_ecousp` (moyen de paiement « Mobile money et carte e-COUSP »), branché sur le système de paiement standard de Moodle et sur la méthode d'inscription « Inscription après paiement » (`enrol_fee`). Dès qu'un paiement est confirmé, l'apprenant est inscrit à la formation.

## Ce que voit l'apprenant

1. Le catalogue et la fiche de la formation affichent le prix (par exemple « 25,00 $US » ou « 50 000,00 CDF »).
2. Le bouton « Payer et s'inscrire » ouvre la page de paiement : choix du moyen, numéro mobile money, récapitulatif de la commande.
3. L'opérateur (ou la banque) confirme le paiement. En mode test, un écran simulé permet de confirmer, refuser ou annuler.
4. La page de résultat propose « Commencer la formation » et le reçu, imprimable ou enregistrable en PDF.
5. « Mon espace » liste tous ses paiements, avec le reçu de chacun.

## Fixer le prix d'une formation

Dans la formation : menu « Plus » > « Fiche catalogue ». Choisir le type d'accès « Payante » (ou « Mixte »), puis le prix et la devise (USD ou CDF, réglables dans les réglages du plugin `local_ecousp`, champ « Devises »).

- **Payante** : l'auto-inscription gratuite est désactivée, la formation ne peut être rejointe qu'après paiement.
- **Mixte** : le paiement s'ajoute aux autres méthodes d'inscription, qui restent actives.
- **Gratuite** ou **Réservée** : la méthode de paiement est désactivée.

## Mode test (réglage par défaut)

À l'installation, le plugin crée le compte de paiement « COUSP : paiements des formations » en **mode test** : aucun argent ne circule, chaque écran l'indique par un bandeau jaune et les reçus portent la mention « Paiement de test ». Ce mode sert aux démonstrations et à la formation des équipes.

Pour essayer avec des données d'exemple :

```bash
docker compose exec --user www-data php php local/ecousp/cli/demo_payments.php
```

Le script fixe un prix sur trois formations de démonstration (25 USD, 50 000 CDF, 15 USD) et enregistre quelques paiements de test (acceptés, refusé, en attente, annulé).

## Prestataire réel : PawaPay (mobile money)

Les paiements réels passent par [PawaPay](https://pawapay.io), agrégateur de mobile money présent en RDC. PawaPay remplace CinetPay, retiré de la plateforme.

| Moyen e-COUSP | Opérateur chez PawaPay | Devises |
|---|---|---|
| M-Pesa | `VODACOM_MPESA_COD` | USD, CDF |
| Orange Money | `ORANGE_COD` | USD, CDF |
| Airtel Money | `AIRTEL_COD` | USD, CDF |

**Comment se passe un paiement.** L'apprenant choisit son opérateur et saisit son numéro sur la page de paiement e-COUSP. La plateforme envoie la demande à PawaPay (API v2, « dépôt » direct), l'opérateur affiche une demande de confirmation sur le téléphone et l'apprenant valide avec son code PIN. La page « En attente de confirmation » s'actualise d'un clic ; dès que l'opérateur confirme, l'apprenant est inscrit. Il n'y a pas de redirection vers une page externe.

**Carte bancaire.** PawaPay ne traite que le mobile money. Quand le prestataire est PawaPay, l'option « Carte bancaire » disparaît de la page de paiement et des réglages, même si elle était cochée. Elle reste disponible en mode test (simulation) pour les démonstrations. Accepter de vraies cartes (Visa, Mastercard) demandera un second prestataire, à choisir avec la validation juridique et fiscale ; le plugin est prévu pour en accueillir un autre.

### Trois réglages de prestataire

Administration du site > Généralités > Paiements > Comptes de paiement > « COUSP : paiements des formations » > « Mobile money et carte e-COUSP », champ **Prestataire** :

| Choix | Ce qui se passe | Argent |
|---|---|---|
| Mode test (simulation) | Écran d'opérateur simulé dans e-COUSP. Réglage par défaut. | Aucun |
| PawaPay bac à sable (tests, sans argent) | Vraie API de test de PawaPay (`api.sandbox.pawapay.io`), avec ses numéros de test. Utilisable avant la validation juridique. | Aucun |
| PawaPay (paiements réels) | API de production (`api.pawapay.io`). Bloqué tant que « Activer les paiements réels » n'est pas coché. | Réel |

Les paiements du bac à sable sont marqués « Test » partout (bandeau, reçus, registre), comme ceux de la simulation.

### Essayer PawaPay en bac à sable

1. Créer un compte sur le tableau de bord bac à sable : https://dashboard.sandbox.pawapay.io et y générer un **jeton API**.
2. Dans le tableau de bord, régler l'**adresse de notification des dépôts** (« deposits callback URL ») sur `https://<domaine>/payment/gateway/ecousp/notify.php`. Elle doit être en HTTPS et joignable depuis Internet ; en local (localhost) elle ne l'est pas, mais le bouton « Actualiser » et la tâche planifiée relisent l'état quand même.
3. Dans e-COUSP, choisir le prestataire « PawaPay bac à sable », coller le jeton dans « Jeton API PawaPay », enregistrer.
4. Payer une formation avec un numéro de test PawaPay (le code PIN n'est pas demandé en bac à sable) :

| Opérateur | Paiement accepté | Paiement refusé (exemple) |
|---|---|---|
| M-Pesa | 243813456789 | 243813456049 (solde insuffisant) |
| Orange Money | 243893456789 | 243893456039 (paiement non approuvé) |
| Airtel Money | 243973456789 | 243973456069 (échec non précisé) |

Les numéros se saisissent comme l'apprenant le ferait (0813456789, +243 81 345 6789…) : e-COUSP les met au format international.

### Passer aux paiements réels

Les paiements réels restent **désactivés** tant que la validation juridique et fiscale du COUSP n'est pas faite. Quand elle l'est :

1. Terminer l'ouverture du compte marchand PawaPay (l'accès à la production se demande depuis le compte bac à sable), puis générer un jeton API sur https://dashboard.pawapay.io (il est différent de celui du bac à sable).
2. Dans le tableau de bord de production, régler l'adresse de notification des dépôts sur `https://<domaine>/payment/gateway/ecousp/notify.php`.
3. Administration du site > Plugins > Plugins locaux > e-COUSP : cocher « Activer les paiements réels ».
4. Dans le compte de paiement, choisir le prestataire « PawaPay (paiements réels) », coller le jeton de production, enregistrer.
5. Faire un premier paiement réel d'un petit montant pour vérifier toute la chaîne.

Montants : en USD, deux décimales au plus ; en CDF, arrondi au franc supérieur (M-Pesa n'accepte pas de décimales en CDF). Le texte affiché sur le téléphone du payeur est « COUSP RDC formation ».

Si le pare-feu du serveur filtre les entrées, autoriser les adresses d'où PawaPay envoie ses notifications (liste dans la documentation PawaPay, rubrique « What to know »). Ce n'est pas indispensable : une notification ne valide rien à elle seule.

## Sécurité

- Le montant et la devise viennent toujours de la formation, jamais du navigateur.
- Une notification de PawaPay ne valide rien à elle seule : elle indique seulement quel paiement a changé. L'état est relu auprès de l'API PawaPay (`GET /v2/deposits/{depositId}`), et un montant ou une devise différents sont refusés. Une fausse notification ne peut donc pas inscrire un apprenant.
- L'identifiant de dépôt envoyé à PawaPay est un UUID dérivé de la référence e-COUSP (ECP-…) : même si la réponse à la demande se perd, le paiement est retrouvé. Un paiement inconnu de PawaPay 15 minutes après la demande est classé « Refusé » (motif NOT_FOUND).
- Le jeton API est stocké dans la configuration du compte de paiement (champ masqué) et n'est jamais affiché aux apprenants.
- Un paiement confirmé plusieurs fois n'inscrit qu'une fois (verrou par transaction).
- Une tâche planifiée (toutes les 10 minutes) relance les paiements en attente au cas où une notification se perdrait, et annule ceux abandonnés depuis plus de 24 heures.
- e-COUSP ne voit jamais les numéros de carte (mode test seulement). Les numéros mobile money sont masqués à l'affichage. Données envoyées à PawaPay : numéro mobile money, montant, devise et référence du paiement (ni nom ni e-mail).
- Données personnelles : déclarées à l'API de confidentialité de Moodle (export et suppression sur demande).

## Mise à jour depuis CinetPay

La version 0.2.0 du plugin `paygw_ecousp` retire CinetPay. À la mise à jour, un compte de paiement qui était réglé sur CinetPay repasse en mode test et ses clés CinetPay sont effacées (les paiements réels n'ont jamais été activés avec CinetPay).

## Suivi

**Registre des paiements** : Administration du site > Rapports > Registre des paiements (capacité `paygw/ecousp:viewtransactions`, donnée aux gestionnaires). Totaux encaissés par devise (réels et tests séparés), filtres par statut et par mode, recherche par apprenant, formation ou référence, export CSV et Excel, accès à chaque reçu.
