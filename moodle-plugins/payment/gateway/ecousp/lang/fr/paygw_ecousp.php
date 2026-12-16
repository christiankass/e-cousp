<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * French strings for paygw_ecousp.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['assurance_access'] = 'Accès immédiat dès que le paiement est confirmé';
$string['assurance_certificate'] = 'Certificat avec code QR à la fin de la formation';
$string['assurance_secure'] = 'Reçu disponible dans votre espace e-COUSP';
$string['card_note'] = 'Vous saisirez votre carte Visa ou Mastercard sur la page sécurisée du prestataire de paiement. e-COUSP ne voit jamais votre numéro de carte.';
$string['checkout_back'] = 'Retour à la formation';
$string['checkout_choose'] = 'Comment souhaitez-vous payer ?';
$string['checkout_item'] = 'Achat e-COUSP';
$string['checkout_receipt'] = 'Le reçu sera disponible dans votre espace et rattaché à {$a}.';
$string['checkout_title'] = 'Paiement';
$string['col_amount'] = 'Montant';
$string['col_date'] = 'Date';
$string['col_description'] = 'Formation';
$string['col_email'] = 'E-mail';
$string['col_method'] = 'Moyen';
$string['col_mode'] = 'Mode';
$string['col_payer'] = 'Apprenant';
$string['col_providerref'] = 'Référence opérateur';
$string['col_reference'] = 'Référence';
$string['col_status'] = 'Statut';
$string['defaultaccount'] = 'COUSP : paiements des formations';
$string['ecousp:viewtransactions'] = 'Voir le registre des paiements et tous les reçus';
$string['errormethod'] = 'Choisissez un moyen de paiement.';
$string['errornomethod'] = 'Choisissez au moins un moyen de paiement.';
$string['errornomobilemethod'] = 'PawaPay ne prend que le mobile money : choisissez au moins M-Pesa, Orange Money ou Airtel Money.';
$string['errorphone'] = 'Saisissez un numéro mobile money valide, par exemple 0812345678 ou +243 812 345 678.';
$string['errorprovider'] = 'Le prestataire de paiement a refusé la demande : {$a}';
$string['errorrealdisabled'] = 'Les paiements réels ne sont pas encore activés sur la plateforme.';
$string['errortestdisabled'] = 'Ce compte de paiement est encore en mode test alors que les paiements réels sont activés : le paiement ne peut pas être pris. Contactez l\'équipe de la plateforme.';
$string['errortransaction'] = 'Ce paiement est introuvable.';
$string['errorunavailable'] = 'Le paiement en ligne n\'est pas disponible pour cet article.';
$string['export_csv'] = 'Exporter en CSV';
$string['export_xlsx'] = 'Exporter en Excel';
$string['filter_allmodes'] = 'Tous les modes';
$string['filter_allstatuses'] = 'Tous les statuts';
$string['filter_apply'] = 'Filtrer';
$string['filter_search'] = 'Apprenant, formation ou référence';
$string['gatewaydescription'] = 'Mobile money (M-Pesa, Orange Money, Airtel Money) ou carte bancaire.';
$string['gatewayname'] = 'Mobile money ou carte';
$string['manageaccounts'] = 'Comptes de paiement';
$string['method_airtel'] = 'Airtel Money';
$string['method_airtel_hint'] = 'Portefeuille Airtel';
$string['method_card'] = 'Carte bancaire';
$string['method_card_hint'] = 'Visa, Mastercard';
$string['method_mpesa'] = 'M-Pesa';
$string['method_mpesa_hint'] = 'Portefeuille Vodacom';
$string['method_orange'] = 'Orange Money';
$string['method_orange_hint'] = 'Portefeuille Orange';
$string['methods'] = 'Moyens de paiement proposés';
$string['methods_help'] = 'Moyens que l\'apprenant peut choisir sur la page de paiement.';
$string['mode_live'] = 'Réel';
$string['mode_test'] = 'Test';
$string['pawapaytoken'] = 'Jeton API PawaPay';
$string['pawapaytoken_help'] = 'Jeton API créé dans le tableau de bord PawaPay (bac à sable : dashboard.sandbox.pawapay.io, production : dashboard.pawapay.io). Les jetons du bac à sable et de la production sont différents. L\'état de chaque paiement est toujours relu auprès de l\'API PawaPay.';
$string['paynow'] = 'Payer {$a}';
$string['phone'] = 'Numéro mobile money';
$string['phone_help'] = 'Le numéro du portefeuille qui paie. Une demande de confirmation arrivera sur ce téléphone.';
$string['pluginname'] = 'Mobile money et carte e-COUSP';
$string['pluginname_desc'] = 'Paiement des formations par M-Pesa, Orange Money, Airtel Money ou carte bancaire. Chaque compte de paiement choisit son prestataire : le mode test (aucun argent ne circule) ou PawaPay (mobile money uniquement), en bac à sable ou en production.';
$string['privacy:metadata:pawapay'] = 'Pour les paiements PawaPay, des données sont envoyées à PawaPay, qui traite le paiement avec l\'opérateur mobile money.';
$string['privacy:metadata:pawapay:amount'] = 'Montant et devise du paiement.';
$string['privacy:metadata:pawapay:phone'] = 'Numéro mobile money.';
$string['privacy:metadata:pawapay:reference'] = 'Référence du paiement.';
$string['privacy:metadata:tx'] = 'Tentatives de paiement faites avec la passerelle e-COUSP.';
$string['privacy:metadata:tx:amount'] = 'Montant payé.';
$string['privacy:metadata:tx:currency'] = 'Devise.';
$string['privacy:metadata:tx:description'] = 'Ce qui a été acheté.';
$string['privacy:metadata:tx:method'] = 'Moyen de paiement.';
$string['privacy:metadata:tx:phone'] = 'Numéro mobile money.';
$string['privacy:metadata:tx:reference'] = 'Référence du paiement.';
$string['privacy:metadata:tx:status'] = 'État du paiement.';
$string['privacy:metadata:tx:timecreated'] = 'Date du paiement.';
$string['privacy:metadata:tx:userid'] = 'Apprenant qui a payé.';
$string['provider'] = 'Prestataire';
$string['provider_help'] = 'Mode test : l\'apprenant confirme ou refuse sur un écran simulé et aucun argent ne circule. PawaPay bac à sable : la vraie API de test de PawaPay, avec ses numéros de test ; aucun argent ne circule. PawaPay : paiements réels par mobile money (M-Pesa, Orange Money, Airtel Money), dès que le COUSP a un compte marchand et que les paiements réels sont activés. PawaPay ne prend pas les cartes bancaires : avec PawaPay, la carte n\'est pas proposée.';
$string['provider_pawapay'] = 'PawaPay (paiements réels)';
$string['provider_pawapaysandbox'] = 'PawaPay bac à sable (tests, sans argent)';
$string['provider_simulation'] = 'Mode test (simulation)';
$string['receipt'] = 'Reçu de paiement';
$string['receipt_print'] = 'Imprimer ou enregistrer en PDF';
$string['receipt_printed'] = 'Émis le {$a}';
$string['receipt_test'] = 'Paiement de test : aucun montant n\'a été encaissé.';
$string['receipt_title'] = 'Reçu {$a}';
$string['result_cancelled'] = 'Paiement annulé';
$string['result_cancelled_lead'] = 'Le paiement n\'a pas été fait et rien n\'a été débité. Vous pouvez recommencer quand vous voulez.';
$string['result_failed'] = 'Paiement refusé';
$string['result_failed_lead'] = 'L\'opérateur ou la banque a refusé le paiement de {$a->amount}. Rien n\'a été débité.';
$string['result_history'] = 'Mes paiements';
$string['result_pending'] = 'En attente de confirmation';
$string['result_pending_lead'] = 'Confirmez le paiement de {$a->amount} sur votre téléphone, puis actualisez cette page. Votre accès s\'ouvre dès que l\'opérateur confirme.';
$string['result_receipt'] = 'Voir le reçu';
$string['result_refresh'] = 'Actualiser';
$string['result_retry'] = 'Réessayer';
$string['result_start'] = 'Commencer la formation';
$string['result_success'] = 'Paiement confirmé';
$string['result_success_lead'] = 'Merci. Votre paiement de {$a->amount} est enregistré et vous êtes inscrit à la formation.';
$string['simulate_approve'] = 'Confirmer le paiement';
$string['simulate_cancel'] = 'Annuler';
$string['simulate_card_desc'] = 'En mode test, utilisez la carte de test ci-dessous. Aucun argent ne circule.';
$string['simulate_card_title'] = 'Paiement par carte';
$string['simulate_cardnumber'] = 'Numéro de la carte de test';
$string['simulate_decline'] = 'Simuler un refus';
$string['simulate_declined'] = 'Paiement refusé (simulation)';
$string['simulate_mobile_desc'] = 'Une demande de paiement a été envoyée au {$a}. Sur un vrai téléphone, vous la confirmeriez avec votre code PIN.';
$string['simulate_mobile_title'] = 'Confirmez sur votre téléphone';
$string['simulate_title'] = 'Confirmation du paiement';
$string['status_cancelled'] = 'Annulé';
$string['status_failed'] = 'Refusé';
$string['status_pending'] = 'En attente';
$string['status_success'] = 'Payé';
$string['summary'] = 'Votre commande';
$string['summary_fees'] = 'Frais de paiement ({$a})';
$string['summary_price'] = 'Prix de la formation';
$string['summary_total'] = 'Total';
$string['task_checkpending'] = 'Vérifier les paiements en attente';
$string['testmode'] = 'Mode test';
$string['testmode_desc'] = 'Aucun argent n\'est encaissé. Les paiements ici servent seulement à montrer le fonctionnement.';
$string['totals_live'] = '{$a} paiements réels encaissés';
$string['totals_test'] = '{$a} paiements de test';
$string['transactions'] = 'Registre des paiements';
$string['transactions_count'] = '{$a} paiements';
$string['transactions_empty'] = 'Aucun paiement pour l\'instant';
$string['transactions_empty_desc'] = 'Les paiements apparaissent ici dès qu\'un apprenant paie une formation.';
