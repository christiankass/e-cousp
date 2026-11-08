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
 * Chaînes françaises de local_ecousp.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['commentrequired'] = 'Un commentaire est obligatoire pour cette action.';
$string['currencies'] = 'Devises autorisées';
$string['currencies_desc'] = 'Codes ISO 4217 séparés par des virgules, acceptés pour les formations payantes.';
$string['ecousp:approve'] = 'Approuver, publier et archiver des formations';
$string['ecousp:managepayments'] = 'Gérer les commandes, remboursements et codes promotionnels';
$string['ecousp:managereferencedata'] = 'Gérer les provinces et organisations';
$string['ecousp:review'] = 'Réaliser la relecture technique ou scientifique des formations';
$string['ecousp:submitforreview'] = 'Soumettre une formation à la validation institutionnelle';
$string['ecousp:validate'] = 'Réaliser la validation pédagogique des formations';
$string['ecousp:viewnationalreports'] = 'Consulter les rapports nationaux';
$string['ecousp:viewprovincereports'] = 'Consulter les rapports provinciaux';
$string['enablerealpayments'] = 'Activer les paiements réels';
$string['enablerealpayments_desc'] = 'À laisser désactivé tant que l\'institution n\'a pas terminé sa validation administrative, financière, fiscale et juridique. Désactivé, seuls le paiement manuel et les passerelles en mode test sont disponibles.';
$string['invalidtransition'] = 'L\'action « {$a->action} » n\'est pas permise lorsque la formation est à l\'état « {$a->state} ».';
$string['pluginname'] = 'e-COUSP RDC';
$string['privacy:metadata:audit'] = 'Journal des actions sensibles de validation et financières.';
$string['privacy:metadata:audit:action'] = 'L\'action réalisée.';
$string['privacy:metadata:audit:timecreated'] = 'Date de l\'action.';
$string['privacy:metadata:audit:userid'] = 'L\'utilisateur ayant réalisé l\'action.';
$string['privacy:metadata:order'] = 'Commandes de formations. Aucune donnée bancaire n\'est conservée.';
$string['privacy:metadata:order:amount'] = 'Le montant payé.';
$string['privacy:metadata:order:courseid'] = 'La formation achetée.';
$string['privacy:metadata:order:currency'] = 'La devise du paiement.';
$string['privacy:metadata:order:gatewayref'] = 'La référence de transaction fournie par le prestataire de paiement.';
$string['privacy:metadata:order:status'] = 'Le statut du paiement.';
$string['privacy:metadata:order:timecreated'] = 'Date de création de la commande.';
$string['privacy:metadata:order:userid'] = 'L\'acheteur.';
$string['privacy:metadata:review'] = 'Historique du circuit de validation des formations.';
$string['privacy:metadata:review:courseid'] = 'La formation relue.';
$string['privacy:metadata:review:reviewcomment'] = 'Le commentaire du relecteur.';
$string['privacy:metadata:review:timecreated'] = 'Date de l\'étape.';
$string['privacy:metadata:review:userid'] = 'L\'utilisateur ayant réalisé l\'étape.';
$string['role_ecousp_pedagogicallead'] = 'Responsable pédagogique COUSP';
$string['role_ecousp_pedagogicallead_desc'] = 'Valide et approuve les formations, gère les programmes et les règles de certification, consulte les statistiques nationales et provinciales.';
$string['role_ecousp_provcoordinator'] = 'Coordonnateur provincial de formation';
$string['role_ecousp_provcoordinator_desc'] = 'Gère les groupes d\'apprenants de sa province, affecte les formations et suit la participation et la complétion. À attribuer sur la catégorie de cours de la province.';
$string['role_ecousp_reviewer'] = 'Relecteur scientifique';
$string['role_ecousp_reviewer_desc'] = 'Réalise la relecture technique ou scientifique des formations soumises à validation.';
$string['settings_payments'] = 'Paiements';
$string['settings_payments_desc'] = 'Le paiement ne concerne que les formations ouvertes au public ou aux professionnels externes. Le personnel interne et les partenaires autorisés sont inscrits gratuitement.';
