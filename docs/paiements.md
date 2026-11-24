# Paiements des formations

Les formations payantes se paient par **mobile money** (M-Pesa, Orange Money, Airtel Money) ou par **carte bancaire** (Visa, Mastercard). Les formations gratuites restent gratuites : rien ne change pour elles.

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

## Passer aux paiements réels (CinetPay)

Les paiements réels restent **désactivés** tant que la validation juridique et fiscale du COUSP n'est pas faite. Quand elle l'est :

1. Ouvrir un compte marchand chez [CinetPay](https://cinetpay.com) (couvre la RDC : M-Pesa, Orange Money, Airtel Money, cartes Visa et Mastercard) et récupérer la clé API, l'identifiant du site et la clé secrète.
2. Administration du site > Plugins > Plugins locaux > e-COUSP : cocher « Activer les paiements réels ».
3. Administration du site > Généralités > Paiements > Comptes de paiement > « COUSP : paiements des formations » > « Mobile money et carte e-COUSP » : choisir le prestataire « CinetPay », saisir les trois clés, enregistrer.
4. Dans le back-office CinetPay, l'adresse de notification est `https://<domaine>/payment/gateway/ecousp/notify.php` (elle est aussi envoyée avec chaque paiement).
5. Faire un premier paiement réel d'un petit montant pour vérifier toute la chaîne.

CinetPay n'a pas d'environnement de test séparé : le mode test intégré sert à cela. Les paiements CinetPay acceptent l'USD et le CDF (montant arrondi au multiple de 5 pour le CDF).

## Sécurité

- Le montant et la devise viennent toujours de la formation, jamais du navigateur.
- Une notification de CinetPay ne valide rien à elle seule : l'état du paiement est relu auprès de l'API CinetPay, et un montant ou une devise différents sont refusés. La signature `x-token` est vérifiée avec la clé secrète.
- Un paiement confirmé plusieurs fois n'inscrit qu'une fois (verrou par transaction).
- Une tâche planifiée (toutes les 10 minutes) relance les paiements en attente au cas où une notification se perdrait, et annule ceux abandonnés depuis plus de 24 heures.
- e-COUSP ne voit jamais les numéros de carte : ils sont saisis sur la page sécurisée du prestataire. Les numéros mobile money sont masqués à l'affichage.
- Données personnelles : déclarées à l'API de confidentialité de Moodle (export et suppression sur demande).

## Suivi

**Registre des paiements** : Administration du site > Rapports > Registre des paiements (capacité `paygw/ecousp:viewtransactions`, donnée aux gestionnaires). Totaux encaissés par devise (réels et tests séparés), filtres par statut et par mode, recherche par apprenant, formation ou référence, export CSV et Excel, accès à chaque reçu.
