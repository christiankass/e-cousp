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

$string['accesstype'] = 'Accès';
$string['accesstype_free'] = 'Gratuite';
$string['accesstype_help'] = 'Les formations gratuites et payantes sont visibles de tous. Les formations réservées ne sont visibles que des inscrits. Mixte : gratuite pour le personnel interne, payante pour les externes.';
$string['accesstype_mixed'] = 'Mixte';
$string['accesstype_paid'] = 'Payante';
$string['accesstype_private'] = 'Réservée';
$string['action'] = 'Action';
$string['action_acceptreview'] = 'Accepter la relecture scientifique';
$string['action_approve'] = 'Approuver au nom de l\'institution';
$string['action_archive'] = 'Archiver';
$string['action_publish'] = 'Publier';
$string['action_rejectapproval'] = 'Refuser à l\'approbation institutionnelle';
$string['action_rejectreview'] = 'Refuser à la relecture scientifique';
$string['action_rejectvalidation'] = 'Refuser à la validation pédagogique';
$string['action_restore'] = 'Restaurer en brouillon';
$string['action_revise'] = 'Lancer une révision';
$string['action_submit'] = 'Soumettre à validation';
$string['action_validate'] = 'Valider sur le plan pédagogique';
$string['actionapplied'] = 'C\'est fait. La formation est maintenant : {$a}.';
$string['activitycount'] = '{$a} activités';
$string['allcountries'] = 'Tous les pays';
$string['any'] = 'Tous';
$string['applyaction'] = 'Appliquer';
$string['applyfilters'] = 'Appliquer les filtres';
$string['availableactions'] = 'Actions possibles';
$string['backtonational'] = 'Retour à la vue globale';
$string['browsethemes'] = 'Parcourir par thématique';
$string['bycountry'] = 'Par pays';
$string['bycourse'] = 'Par formation';
$string['byprovince'] = 'Par province (RDC)';
$string['catalogue'] = 'Catalogue des formations';
$string['catalogue_intro'] = 'Formations validées par le COUSP. Connectez-vous pour voir les formations qui vous sont attribuées.';
$string['catalogue_menu'] = 'Catalogue';
$string['cataloguesheet'] = 'Fiche catalogue';
$string['cataloguesheet_accesslocked'] = 'Cette formation a été soumise à validation : son type d\'accès, sa confidentialité et son prix ne peuvent être modifiés que par l\'équipe de la plateforme.';
$string['cataloguesheet_help'] = 'Ces informations apparaissent dans le catalogue une fois la formation publiée.';
$string['certificate_awardedto'] = 'Décerné à';
$string['certificate_date'] = 'Date d\'obtention';
$string['certificate_download'] = 'Télécharger le PDF';
$string['certificate_duration'] = 'Durée';
$string['certificate_forcourse'] = 'pour avoir suivi avec succès la formation';
$string['certificate_hours'] = '{$a} h';
$string['certificate_hoursminutes'] = '{$a->h} h {$a->m} min';
$string['certificate_message_body'] = 'Bonjour {$a->firstname},

Félicitations : vous avez terminé la formation « {$a->course} ». Votre certificat de réussite est prêt.

Télécharger le certificat (PDF) : {$a->downloadurl}

Numéro du certificat : {$a->code}
Toute personne peut vérifier son authenticité ici : {$a->verifyurl}

L\'équipe e-COUSP RDC';
$string['certificate_message_subject'] = 'Votre certificat : {$a->course}';
$string['certificate_minutes'] = '{$a} min';
$string['certificate_notavailable'] = 'Ce certificat n\'est pas disponible. Vos certificats sont dans Mon espace.';
$string['certificate_number'] = 'Certificat n°';
$string['certificate_platform'] = 'Plateforme';
$string['certificate_title'] = 'Certificat de réussite';
$string['certificate_verifyhint'] = 'Vérifier l\'authenticité';
$string['certificates_count'] = '{$a} certificat(s)';
$string['certificates_intro'] = 'Tous les certificats délivrés. Un certificat révoqué apparaît comme tel sur la page publique de vérification : {$a}';
$string['certificates_none'] = 'Aucun certificat pour le moment.';
$string['certificates_reason'] = 'Motif de révocation';
$string['certificates_reasonrequired'] = 'Indiquez le motif de la révocation.';
$string['certificates_register'] = 'Registre des certificats';
$string['certificates_restore'] = 'Rétablir';
$string['certificates_restored'] = 'Le certificat est de nouveau valide.';
$string['certificates_revoke'] = 'Révoquer';
$string['certificates_revoked'] = 'Le certificat est révoqué.';
$string['certificates_search'] = 'Nom, formation ou numéro';
$string['certificates_status_revoked'] = 'Révoqué';
$string['certificates_status_valid'] = 'Valide';
$string['certissuer'] = 'Organisme émetteur';
$string['certissuer_default'] = 'Institut national de santé publique (INSP)
Centre des opérations d\'urgence de santé publique, RDC';
$string['certissuer_desc'] = 'Imprimé en haut du certificat, à côté du logo. Première ligne en gras, les suivantes en dessous.';
$string['certsignatoryname'] = 'Nom du signataire';
$string['certsignatoryname_default'] = 'Christian Ngandu';
$string['certsignatoryname_desc'] = 'Imprimé sous la ligne de signature. Laisser vide pour n\'imprimer que la fonction.';
$string['certsignatorytitle'] = 'Fonction du signataire';
$string['certsignatorytitle_default'] = 'Coordonnateur du COUSP, INSP';
$string['certsignatorytitle_desc'] = 'Imprimée sous la ligne de signature.';
$string['cohortdescription'] = 'Apprenants dont la province du profil est {$a}. Rempli automatiquement par e-COUSP à partir du profil : changer la province dans le profil, pas ici.';
$string['cohortname'] = 'Province : {$a}';
$string['commentrequired'] = 'Un commentaire est obligatoire pour cette action.';
$string['confidentiality'] = 'Confidentialité';
$string['confidentiality_help'] = 'Classement du contenu. Un contenu restreint ne doit être partagé qu\'avec les personnes autorisées.';
$string['confidentiality_internal'] = 'Interne';
$string['confidentiality_public'] = 'Public';
$string['confidentiality_restricted'] = 'Restreint';
$string['continuecourse'] = 'Continuer la formation';
$string['countries'] = 'Pays';
$string['coursecount'] = '{$a} formation(s)';
$string['courseincludes'] = 'Cette formation comprend';
$string['currencies'] = 'Devises autorisées';
$string['currencies_desc'] = 'Codes ISO 4217 séparés par des virgules, acceptés pour les formations payantes.';
$string['currentstate'] = 'État actuel :';
$string['dashboard_country'] = 'Tableau de bord par pays';
$string['dashboard_global'] = 'Tableau de bord global';
$string['dashboard_nodata'] = 'Aucune inscription d\'apprenant pour le moment.';
$string['dashboard_noprovince'] = 'Aucune province n\'est encore attribuée à votre compte de coordonnateur. Un administrateur la renseigne dans votre profil (champ province COUSP) : demandez-le-lui.';
$string['dashboard_provincial'] = 'Tableau de bord provincial';
$string['dashboards'] = 'Tableaux de bord';
$string['dashboards_menu'] = 'Suivi des apprenants';
$string['description'] = 'À propos de cette formation';
$string['difficulty'] = 'Niveau';
$string['difficulty_advanced'] = 'Avancé';
$string['difficulty_beginner'] = 'Débutant';
$string['difficulty_intermediate'] = 'Intermédiaire';
$string['drcprovinces'] = 'Provinces de la RDC';
$string['duedate'] = 'Échéance';
$string['duration'] = 'Durée estimée';
$string['ecousp:approve'] = 'Approuver, publier et archiver des formations';
$string['ecousp:managecertificates'] = 'Gérer le registre des certificats';
$string['ecousp:managepayments'] = 'Gérer les commandes, remboursements et codes promotionnels';
$string['ecousp:managereferencedata'] = 'Gérer les provinces et organisations';
$string['ecousp:review'] = 'Réaliser la relecture technique ou scientifique des formations';
$string['ecousp:submitforreview'] = 'Soumettre une formation à la validation institutionnelle';
$string['ecousp:validate'] = 'Réaliser la validation pédagogique des formations';
$string['ecousp:viewnationalreports'] = 'Consulter les rapports nationaux';
$string['ecousp:viewprovincereports'] = 'Consulter les rapports provinciaux';
$string['enablerealpayments'] = 'Activer les paiements réels';
$string['enablerealpayments_desc'] = 'À laisser désactivé tant que l\'institution n\'a pas terminé sa validation administrative, financière, fiscale et juridique. Désactivé, seuls le paiement manuel et les passerelles en mode test sont disponibles.';
$string['enrolfree'] = 'S\'inscrire gratuitement';
$string['enrolnow'] = 'S\'inscrire';
$string['field_ecousporganisation'] = 'Organisation';
$string['field_ecousporganisation_desc'] = 'Ministère, division provinciale de la santé, zone de santé, organisation internationale, partenaire ou autre organisation pour laquelle vous travaillez.';
$string['field_ecouspprovince'] = 'Province';
$string['field_ecouspprovince_desc'] = 'Pour les personnes qui travaillent en République démocratique du Congo : la province où vous travaillez. Elle vous place dans la cohorte de votre province et dans son tableau de bord. Laissez vide si vous travaillez dans un autre pays.';
$string['field_ecouspservice'] = 'Service';
$string['field_ecouspservice_desc'] = 'Service, cellule ou programme au sein de votre organisation.';
$string['filters'] = 'Filtres';
$string['followup'] = 'Apprenants à relancer';
$string['followup_download'] = 'Télécharger la liste complète';
$string['followup_intro'] = 'Apprenants inscrits qui n\'ont pas terminé la formation et qui ne l\'ont pas ouverte depuis {$a} jours, ou dont la date de fin ou l\'échéance est dépassée.';
$string['followup_none'] = 'Aucun apprenant à relancer.';
$string['followup_truncated'] = 'Les {$a->shown} plus longs silences sont affichés sur {$a->total}. Téléchargez la liste pour les voir tous.';
$string['history'] = 'Historique de validation';
$string['idleprovinces'] = 'Sans apprenant pour le moment : {$a}.';
$string['inactivitydays'] = 'Seuil d\'inactivité (jours)';
$string['inactivitydays_desc'] = 'Un apprenant qui n\'a pas ouvert depuis ce nombre de jours une formation qu\'il n\'a pas terminée est compté comme inactif dans les tableaux de bord.';
$string['includes_certificate'] = 'Certificat de réussite';
$string['includes_mobile'] = 'Accès sur mobile et connexion faible';
$string['invalidtransition'] = 'L\'action « {$a->action} » n\'est pas permise lorsque la formation est à l\'état « {$a->state} ».';
$string['kpi_completed'] = 'Taux d\'achèvement';
$string['kpi_enrolments'] = 'Inscriptions';
$string['kpi_enrolments_hint'] = 'inscriptions d\'apprenants aux formations';
$string['kpi_inactive'] = 'Inactifs';
$string['kpi_inactive_hint'] = 'sans accès depuis {$a} jours';
$string['kpi_late'] = 'En retard';
$string['kpi_late_hint'] = 'date de fin ou échéance dépassée';
$string['kpi_learners'] = 'Apprenants';
$string['kpi_learners_hint'] = 'inscrits à au moins une formation';
$string['kpi_ofenrolments'] = '{$a} inscription(s)';
$string['kpi_started'] = 'Taux de démarrage';
$string['languages'] = 'Langue';
$string['languages_en'] = 'Anglais';
$string['languages_fr'] = 'Français';
$string['languages_fren'] = 'Français et anglais';
$string['lastupdated'] = 'Mis à jour le {$a}';
$string['learner'] = 'Apprenant';
$string['learnercount'] = '{$a} apprenants';
$string['learnercount_one'] = '1 apprenant';
$string['location'] = 'Pays ou province';
$string['messageprovider:certificateissued'] = 'Certificat de réussite disponible';
$string['modality'] = 'Format';
$string['modality_blended'] = 'Mixte';
$string['modality_inperson'] = 'Présentiel complémentaire';
$string['modality_online'] = 'En ligne';
$string['modality_virtualclass'] = 'Classe virtuelle';
$string['modulecount'] = '{$a} modules';
$string['myspace'] = 'Mon espace';
$string['myspace_certificate_date'] = 'Obtenu le {$a}';
$string['myspace_certificate_linkedin'] = 'Ajouter à LinkedIn';
$string['myspace_certificate_number'] = 'N° {$a}';
$string['myspace_certificate_verify'] = 'Lien de vérification';
$string['myspace_certificates'] = 'Mes certificats';
$string['myspace_completed'] = 'Formations terminées';
$string['myspace_completedbadge'] = 'Terminée';
$string['myspace_continue'] = 'Continuer';
$string['myspace_create'] = 'Créer une formation';
$string['myspace_editcourse'] = 'Gérer la formation';
$string['myspace_editprofile'] = 'Compléter mon profil';
$string['myspace_empty_learn'] = 'Vous ne suivez encore aucune formation. Choisissez-en une dans le catalogue : l\'inscription aux formations gratuites est immédiate.';
$string['myspace_empty_teach'] = 'Vous n\'avez encore aucune formation. Cliquez sur « Créer une formation » pour commencer : vous la construisez module par module, puis vous la soumettez à validation.';
$string['myspace_explore'] = 'Explorer le catalogue';
$string['myspace_hello'] = 'Bonjour {$a}';
$string['myspace_hidden'] = 'Masquée aux apprenants';
$string['myspace_inprogress'] = 'Formations en cours';
$string['myspace_intro_learn'] = 'Reprenez vos formations là où vous les avez laissées.';
$string['myspace_intro_teach'] = 'Vos formations, leurs apprenants et leur circuit de validation.';
$string['myspace_learners'] = '{$a} apprenant(s)';
$string['myspace_progress'] = 'Suivi de l\'achèvement';
$string['myspace_queue'] = 'Formations à valider';
$string['myspace_stat_certificates'] = 'Certificats';
$string['myspace_stat_completed'] = 'Terminées';
$string['myspace_stat_inprogress'] = 'En cours';
$string['myspace_stat_learners'] = 'Apprenants';
$string['myspace_stat_pending'] = 'En validation';
$string['myspace_stat_taught'] = 'Formations animées';
$string['myspace_suggestions'] = 'Pour commencer';
$string['myspace_tab_learn'] = 'Mes apprentissages';
$string['myspace_tab_teach'] = 'Espace formateur';
$string['myspace_teaching'] = 'Mes formations';
$string['new'] = 'Nouveau';
$string['newstate'] = 'Nouvel état';
$string['noactionavailable'] = 'Aucune action de validation ne vous est ouverte à cette étape.';
$string['nocountry'] = 'Pays non renseigné';
$string['nocourses'] = 'Aucune formation ne correspond à ces critères.';
$string['nohistory'] = 'Cette formation n\'a pas encore été soumise à validation.';
$string['noprovince'] = 'Province non renseignée';
$string['passwordhint'] = '{$a->length} caractères minimum, avec {$a->rules}.';
$string['passwordhint_and'] = 'et';
$string['passwordhint_digit'] = 'un chiffre';
$string['passwordhint_length'] = '{$a} caractères minimum.';
$string['passwordhint_lower'] = 'une minuscule';
$string['passwordhint_symbol'] = 'un symbole (* - #)';
$string['passwordhint_upper'] = 'une majuscule';
$string['pluginname'] = 'e-COUSP RDC';
$string['privacy:metadata:preference:coordinatorprovince'] = 'Province dont un coordonnateur provincial peut voir le tableau de bord, attribuée par un administrateur.';
$string['privacy:metadata:audit'] = 'Journal des actions sensibles de validation et financières.';
$string['privacy:metadata:audit:action'] = 'L\'action réalisée.';
$string['privacy:metadata:audit:timecreated'] = 'Date de l\'action.';
$string['privacy:metadata:audit:userid'] = 'L\'utilisateur ayant réalisé l\'action.';
$string['privacy:metadata:certificate'] = 'Certificats de réussite délivrés à l\'apprenant.';
$string['privacy:metadata:certificate:code'] = 'Le numéro public du certificat.';
$string['privacy:metadata:certificate:courseid'] = 'La formation terminée.';
$string['privacy:metadata:certificate:fullname'] = 'Le nom du titulaire imprimé sur le certificat.';
$string['privacy:metadata:certificate:timecompleted'] = 'Date d\'achèvement de la formation.';
$string['privacy:metadata:certificate:userid'] = 'Le titulaire du certificat.';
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
$string['privatecourse'] = 'Cette formation est réservée aux équipes autorisées. Contactez votre coordonnateur de formation pour y accéder.';
$string['profilecategory'] = 'COUSP';
$string['programme'] = 'Programme de la formation';
$string['progresspercent'] = '{$a} % terminé';
$string['queue'] = 'Formations en attente de ma validation';
$string['queueempty'] = 'Aucune formation ne vous attend.';
$string['reason'] = 'Motif';
$string['reason_inactive'] = 'Inactif';
$string['reason_late'] = 'En retard';
$string['reason_notstarted'] = 'Jamais commencé';
$string['resetfilters'] = 'Effacer les filtres';
$string['results'] = 'Résultats';
$string['reviewcomment'] = 'Commentaire';
$string['reviewcomment_help'] = 'Expliquez votre décision. Un commentaire est obligatoire pour refuser, réviser, archiver ou restaurer une formation.';
$string['role_ecousp_pedagogicallead'] = 'Responsable pédagogique COUSP';
$string['role_ecousp_pedagogicallead_desc'] = 'Valide et approuve les formations, gère les programmes et les règles de certification, consulte les statistiques nationales et provinciales.';
$string['role_ecousp_provcoordinator'] = 'Coordonnateur provincial de formation';
$string['role_ecousp_provcoordinator_desc'] = 'Suit les apprenants de sa province : participation, achèvement et apprenants à relancer. À attribuer au niveau du système ; la province est celle de son profil.';
$string['role_ecousp_reviewer'] = 'Relecteur scientifique';
$string['role_ecousp_reviewer_desc'] = 'Réalise la relecture technique ou scientifique des formations soumises à validation.';
$string['searchcatalogue'] = 'Rechercher dans le catalogue';
$string['searchplaceholder'] = 'Rechercher par titre ou mot-clé';
$string['settings_certificates'] = 'Certificats';
$string['settings_certificates_desc'] = 'Un certificat est délivré automatiquement quand Moodle marque une formation comme terminée. Le code QR mène à la page publique de vérification.';
$string['settings_dashboards'] = 'Tableaux de bord';
$string['settings_dashboards_desc'] = 'Chiffres présentés au responsable pédagogique (national) et aux coordonnateurs provinciaux (leur province).';
$string['settings_payments'] = 'Paiements';
$string['settings_payments_desc'] = 'Le paiement ne concerne que les formations ouvertes au public ou aux professionnels externes. Le personnel interne et les partenaires autorisés sont inscrits gratuitement.';
$string['share_description'] = 'Formations certifiantes en français et en anglais pour les agents de santé et les équipes de riposte, en RDC et ailleurs. Apprenez en ligne, à votre rythme, avec un certificat vérifiable.';
$string['share_imagealt'] = 'e-COUSP, la plateforme de formation aux urgences de santé publique de l\'Institut National de Santé Publique (INSP), RDC.';
$string['share_title'] = '{$a} : formations aux urgences de santé publique';
$string['show'] = 'Afficher';
$string['state'] = 'État';
$string['state_approved'] = 'Approuvée, prête à publier';
$string['state_archived'] = 'Archivée';
$string['state_draft'] = 'Brouillon';
$string['state_published'] = 'Publiée';
$string['state_reviewed'] = 'En attente de validation pédagogique';
$string['state_submitted'] = 'En attente de relecture scientifique';
$string['state_validated'] = 'En attente d\'approbation institutionnelle';
$string['statehelp_approved'] = 'La formation peut être publiée dans le catalogue.';
$string['statehelp_archived'] = 'La formation est masquée aux apprenants. Son historique est conservé.';
$string['statehelp_draft'] = 'Le formateur prépare le contenu. Soumettez-le quand il est prêt pour la relecture.';
$string['statehelp_published'] = 'Les apprenants voient la formation. Lancez une révision pour la mettre à jour ; elle reste visible pendant ce temps.';
$string['statehelp_reviewed'] = 'Le responsable pédagogique vérifie la conception pédagogique et l\'harmonisation.';
$string['statehelp_submitted'] = 'Un relecteur scientifique vérifie l\'exactitude technique et scientifique.';
$string['statehelp_validated'] = 'L\'institution donne son approbation finale.';
$string['targetaudience'] = 'Public cible';
$string['task_issuecertificates'] = 'Délivrer les certificats de réussite manquants';
$string['task_syncprovincecohorts'] = 'Synchroniser les cohortes provinciales';
$string['theme'] = 'Thématique';
$string['trainers'] = 'Formateurs';
$string['validation'] = 'Validation institutionnelle';
$string['verify_another'] = 'Vérifier un autre numéro';
$string['verify_checkedat'] = 'Vérifié dans le registre e-COUSP le {$a}.';
$string['verify_codehelp'] = 'Dix lettres et chiffres, en bas à droite du certificat, à côté du code QR.';
$string['verify_codelabel'] = 'Numéro du certificat';
$string['verify_course'] = 'Formation';
$string['verify_date'] = 'Date d\'obtention';
$string['verify_duration'] = 'Durée';
$string['verify_holder'] = 'Titulaire';
$string['verify_how'] = 'Comment vérifier';
$string['verify_how1'] = 'Scannez le code QR du certificat avec un téléphone : cette page s\'ouvre avec le résultat.';
$string['verify_how2'] = 'Ou saisissez le numéro imprimé à côté du code QR.';
$string['verify_how3'] = 'Comparez le nom et la formation affichés avec ceux du document présenté.';
$string['verify_issuedby'] = 'Les certificats sont délivrés par {$a} sur la plateforme e-COUSP RDC, à la fin d\'une formation terminée.';
$string['verify_issuer'] = 'Délivré par';
$string['verify_number'] = 'Numéro';
$string['verify_revoked'] = 'Certificat révoqué';
$string['verify_revoked_desc'] = 'Ce certificat a été délivré puis révoqué le {$a}. Il n\'est plus valide.';
$string['verify_submit'] = 'Vérifier';
$string['verify_title'] = 'Vérifier un certificat';
$string['verify_unknown'] = 'Aucun certificat ne porte ce numéro';
$string['verify_unknown_desc'] = 'Vérifiez la saisie : dix caractères, par exemple 7KQ2M-XH4PD. Les numéros n\'utilisent jamais 0, 1, I, L ni O.';
$string['verify_valid'] = 'Certificat authentique';
$string['verify_valid_desc'] = 'Ce certificat a bien été délivré sur e-COUSP RDC et il est valide.';
$string['view'] = 'Vue';
$string['waitingsince'] = 'En attente depuis';
$string['enrolpaid'] = 'Payer et s\'inscrire';
$string['enrolpaid_note'] = 'M-Pesa, Orange Money, Airtel Money ou carte bancaire. L\'accès s\'ouvre dès que le paiement est confirmé.';
$string['myspace_payment_follow'] = 'Suivre le paiement';
$string['myspace_payment_receipt'] = 'Reçu';
$string['myspace_payment_test'] = 'Test';
$string['myspace_payments'] = 'Mes paiements';
$string['price'] = 'Prix';
$string['price_help'] = 'Prix de la formation pour un accès payant ou mixte. Il est appliqué à la méthode « Inscription après paiement » du cours, reliée au compte de paiement du COUSP. Une formation payante ne peut plus être rejointe gratuitement (l\'auto-inscription est désactivée).';
$string['price_noaccount'] = 'Aucun compte de paiement n\'existe encore. Créez-en un dans Administration du site > Généralités > Paiements > Comptes de paiement.';
$string['price_required'] = 'Saisissez un prix supérieur à zéro pour une formation payante.';

// Espace formateur sans administration (0.9.0).
$string['award_notenrolled'] = 'Cette personne n\'est pas inscrite à la formation.';
$string['builder_activity_intro'] = 'Courte description (facultatif)';
$string['builder_activity_name'] = 'Titre';
$string['builder_activitycount'] = '{$a} activité(s)';
$string['builder_add'] = 'Ajouter :';
$string['builder_add_assign'] = 'Ajouter le devoir';
$string['builder_add_file'] = 'Ajouter le document';
$string['builder_add_lesson'] = 'Ajouter la leçon';
$string['builder_add_link'] = 'Ajouter le lien';
$string['builder_add_quiz'] = 'Créer le quiz';
$string['builder_add_video'] = 'Ajouter la vidéo';
$string['builder_addsection'] = 'Ajouter un module';
$string['builder_assign_duedate'] = 'À rendre avant le';
$string['builder_assign_grade'] = 'Noté sur';
$string['builder_assign_gradeerror'] = 'Saisissez une note maximale entre 1 et 100.';
$string['builder_assign_instructions'] = 'Consignes';
$string['builder_badurl'] = 'Saisissez une adresse complète qui commence par https://';
$string['builder_certmode'] = 'Délivrance';
$string['builder_certmode_auto'] = 'Automatique quand l\'apprenant a tout terminé';
$string['builder_certmode_help'] = 'Délivré par le formateur : vous notez les apprenants dans la page « Apprenants et notes » et vous délivrez vous-même le document à ceux qui ont réussi.

Automatique : le document est délivré dès que l\'apprenant a lu toutes les leçons obligatoires et réussi tous les quiz obligatoires. Vous pouvez aussi le délivrer à la main.';
$string['builder_certmode_trainer'] = 'Délivré par le formateur, après notation';
$string['builder_certrule_auto'] = '{$a} automatique';
$string['builder_certrule_trainer'] = '{$a} délivré par le formateur';
$string['builder_confirm_activity'] = 'Supprimer « {$a} » ? Les réponses et notes des apprenants pour cette activité seront perdues.';
$string['builder_confirm_section'] = 'Supprimer le module « {$a} » et toutes ses activités ?';
$string['builder_course_catalogue'] = 'Présentation dans le catalogue';
$string['builder_course_category'] = 'Thématique';
$string['builder_course_certificate'] = 'Certificat ou diplôme';
$string['builder_course_create'] = 'Créer la formation';
$string['builder_course_created'] = 'La formation est créée. Ajoutez maintenant vos modules et vos contenus.';
$string['builder_course_edit'] = 'Fiche de la formation';
$string['builder_course_fullname'] = 'Titre de la formation';
$string['builder_course_general'] = 'La formation';
$string['builder_course_hours'] = 'Durée estimée (heures)';
$string['builder_course_image'] = 'Photo de couverture';
$string['builder_course_image_help'] = 'Image JPG ou PNG, de préférence 960 × 600 pixels. Sans photo, une couverture de couleur est utilisée.';
$string['builder_course_intro'] = 'Renseignez la fiche de votre formation. Elle reste invisible des apprenants tant qu\'elle n\'est pas validée et publiée par le COUSP.';
$string['builder_course_new'] = 'Nouvelle formation';
$string['builder_course_summary'] = 'Résumé';
$string['builder_course_summary_help'] = 'Deux à quatre phrases : à quoi sert la formation et ce que l\'apprenant saura faire à la fin. Ce texte est affiché dans le catalogue.';
$string['builder_deleted'] = '« {$a} » est supprimé.';
$string['builder_doctype'] = 'Document délivré';
$string['builder_edit_lesson'] = 'Modifier la leçon';
$string['builder_edit_link'] = 'Modifier le lien';
$string['builder_edit_video'] = 'Modifier la vidéo';
$string['builder_file_file'] = 'Fichier';
$string['builder_file_file_help'] = 'PDF, Word, PowerPoint, Excel, image, son ou vidéo, 50 Mo au plus. Préférez le PDF : il s\'ouvre sur tous les téléphones.';
$string['builder_grade_assign'] = 'Corriger';
$string['builder_help_assign'] = 'Un devoir demande à l\'apprenant de rendre un travail (texte ou fichier). Vous le corrigez et le notez depuis « Corriger ».';
$string['builder_help_file'] = 'Déposez un document de référence : support de cours, protocole, fiche technique.';
$string['builder_help_lesson'] = 'Rédigez la leçon directement ici. Vous pouvez mettre des titres, des listes, des tableaux et insérer des images.';
$string['builder_help_link'] = 'Lien vers une ressource externe : site de l\'OMS, guide en ligne, article.';
$string['builder_help_quiz'] = 'Écrivez vos questions à choix multiple : l\'énoncé, deux à quatre réponses et la bonne réponse. La correction est automatique.';
$string['builder_help_video'] = 'Collez l\'adresse d\'une vidéo YouTube ou Vimeo : elle s\'affiche directement dans la leçon.';
$string['builder_kind_assign'] = 'Devoir';
$string['builder_kind_file'] = 'Document';
$string['builder_kind_lesson'] = 'Leçon';
$string['builder_kind_link'] = 'Lien';
$string['builder_kind_quiz'] = 'Quiz';
$string['builder_kind_video'] = 'Vidéo';
$string['builder_lastreject'] = 'Dernier retour des relecteurs :';
$string['builder_lesson_content'] = 'Contenu de la leçon';
$string['builder_lesson_content_help'] = 'Conseil : 700 à 1 200 mots par leçon, des paragraphes courts, lisibles sur téléphone. Citez vos sources. Aucune donnée de patient.';
$string['builder_link_url'] = 'Adresse (URL)';
$string['builder_locked'] = 'Cette formation est en cours de validation ou publiée : son contenu ne peut plus être modifié. Demandez une révision depuis la page Validation.';
$string['builder_nosection'] = 'Votre formation est vide. Commencez par ajouter un module, puis ses leçons et son quiz.';
$string['builder_notsimple'] = 'Cette activité se modifie dans l\'éditeur de Moodle.';
$string['builder_preview'] = 'Voir comme un apprenant';
$string['builder_questions'] = 'Questions';
$string['builder_quiz_addquestions'] = 'Ajouter 2 questions';
$string['builder_quiz_answer'] = 'Réponse {$a}';
$string['builder_quiz_attempts'] = 'Nombre de tentatives';
$string['builder_quiz_correct'] = 'Bonne réponse';
$string['builder_quiz_emptycorrect'] = 'La bonne réponse choisie est vide.';
$string['builder_quiz_feedback'] = 'Explication montrée après la réponse (facultatif)';
$string['builder_quiz_noquestion'] = 'Écrivez au moins une question.';
$string['builder_quiz_notext'] = 'Écrivez l\'énoncé de la question.';
$string['builder_quiz_pass'] = 'Note de réussite (%)';
$string['builder_quiz_passerror'] = 'Saisissez un pourcentage entre 0 et 100.';
$string['builder_quiz_qtext'] = 'Énoncé';
$string['builder_quiz_question'] = 'Question {$a}';
$string['builder_quiz_timelimit'] = 'Durée limite (minutes)';
$string['builder_quiz_timelimit_help'] = '0 pour aucune limite de temps.';
$string['builder_quiz_twoanswers'] = 'Proposez au moins deux réponses.';
$string['builder_required'] = 'Obligatoire';
$string['builder_required_assign'] = 'Le devoir doit être rendu pour terminer la formation';
$string['builder_required_file'] = 'Le document doit être ouvert pour terminer la formation';
$string['builder_required_lesson'] = 'La leçon doit être lue pour terminer la formation';
$string['builder_required_link'] = 'Le lien doit être ouvert pour terminer la formation';
$string['builder_required_quiz'] = 'Le quiz doit être réussi pour terminer la formation';
$string['builder_required_tag'] = 'Obligatoire';
$string['builder_required_video'] = 'La vidéo doit être ouverte pour terminer la formation';
$string['builder_section_default'] = 'Module {$a}';
$string['builder_section_edit'] = 'Modifier le module';
$string['builder_section_empty'] = 'Ce module ne contient encore rien.';
$string['builder_section_general'] = 'Présentation';
$string['builder_section_name'] = 'Titre du module';
$string['builder_section_summary'] = 'Introduction du module (facultatif)';
$string['builder_sheet'] = 'Fiche de la formation';
$string['builder_statehelp_approved'] = 'Approuvée : elle sera publiée sous peu.';
$string['builder_statehelp_archived'] = 'Archivée : elle n\'est plus proposée aux apprenants.';
$string['builder_statehelp_draft'] = 'Brouillon : construisez vos modules et contenus, puis soumettez la formation à validation. Elle reste invisible des apprenants jusqu\'à sa publication.';
$string['builder_statehelp_published'] = 'Publiée : les apprenants peuvent s\'inscrire. Pour modifier le contenu, demandez une révision depuis la page Validation.';
$string['builder_statehelp_reviewed'] = 'En validation pédagogique : le contenu ne peut pas être modifié pendant la validation.';
$string['builder_statehelp_submitted'] = 'Soumise : les relecteurs examinent votre formation. Le contenu ne peut pas être modifié pendant la validation.';
$string['builder_statehelp_validated'] = 'En approbation institutionnelle : le contenu ne peut pas être modifié pendant la validation.';
$string['builder_submit'] = 'Soumettre à validation';
$string['builder_submit_comment'] = 'Message pour les relecteurs (facultatif)';
$string['builder_submit_empty'] = 'Ajoutez au moins une activité avant de soumettre la formation.';
$string['builder_submitted'] = 'La formation est soumise. Vous serez informé de la décision des relecteurs.';
$string['builder_title'] = 'Atelier de la formation';
$string['builder_video_notes'] = 'Notes sous la vidéo (facultatif)';
$string['builder_video_url'] = 'Adresse de la vidéo';
$string['builder_video_url_help'] = 'Adresse YouTube (https://www.youtube.com/watch?v=…) ou Vimeo. La vidéo est lue directement dans la plateforme.';
$string['certificate_grade'] = 'Note';
$string['certificate_trainer'] = 'Formateur';
$string['diploma_title'] = 'Diplôme';
$string['ecousp:issuecertificates'] = 'Délivrer les certificats et diplômes d\'une formation';
$string['ecousp:managetrainers'] = 'Accepter ou refuser les demandes de formateur';
$string['learners_award'] = 'Délivrer';
$string['learners_awarded'] = '{$a->title} délivré à {$a->name} (n° {$a->code}).';
$string['learners_correct'] = 'Corriger';
$string['learners_gradeerror'] = 'Une note n\'a pas été enregistrée : saisissez un nombre entre 0 et {$a}.';
$string['learners_gradehelp'] = 'La note imprimée sur le document est votre note ; sans note de votre part, c\'est la note finale de la formation.';
$string['learners_learner'] = 'Apprenant';
$string['learners_menu'] = 'Apprenants et notes';
$string['learners_none'] = 'Aucun apprenant inscrit pour le moment. Les apprenants s\'inscrivent depuis le catalogue une fois la formation publiée ; vous pouvez aussi les inscrire depuis Participants.';
$string['learners_printed'] = 'Note imprimée : {$a}';
$string['learners_progress'] = 'Progression';
$string['learners_results'] = 'Résultats';
$string['learners_revoke_help'] = 'Le document n° {$a} sera marqué comme révoqué sur la page publique de vérification. Vous pourrez en délivrer un nouveau.';
$string['learners_revoke_title'] = 'Révoquer le document de {$a}';
$string['learners_rule_auto'] = '{$a} délivré automatiquement quand l\'apprenant a tout terminé. Vous pouvez aussi le délivrer vous-même.';
$string['learners_rule_trainer'] = 'Notez vos apprenants, puis délivrez le document « {$a} » à ceux qui ont réussi.';
$string['learners_savegrades'] = 'Enregistrer les notes';
$string['learners_stat_complete'] = 'Ont tout terminé';
$string['learners_stat_issued'] = 'Délivrés ({$a})';
$string['learners_tests'] = 'Tests et devoirs';
$string['learners_title'] = 'Apprenants';
$string['learners_total'] = 'Note finale';
$string['learners_trainergrade'] = 'Note du formateur';
$string['messageprovider:trainerdecision'] = 'Décision sur ma demande de formateur';
$string['messageprovider:trainerrequest'] = 'Nouvelle demande de formateur';
$string['myspace_certificate_grade'] = 'Note : {$a}';
$string['privacy:metadata:trainerreq'] = 'Demandes pour devenir formateur.';
$string['privacy:metadata:trainerreq:courseidea'] = 'La formation que la personne prévoit de créer.';
$string['privacy:metadata:trainerreq:expertise'] = 'Les domaines d\'expertise déclarés.';
$string['privacy:metadata:trainerreq:motivation'] = 'La motivation déclarée.';
$string['privacy:metadata:trainerreq:organisation'] = 'L\'organisation déclarée.';
$string['privacy:metadata:trainerreq:position'] = 'La fonction déclarée.';
$string['privacy:metadata:trainerreq:reviewcomment'] = 'Le message joint à la décision.';
$string['privacy:metadata:trainerreq:status'] = 'L\'état de la demande.';
$string['privacy:metadata:trainerreq:timecreated'] = 'La date de la demande.';
$string['privacy:metadata:trainerreq:userid'] = 'La personne qui demande à devenir formateur.';
$string['role_ecousp_trainer'] = 'Formateur e-COUSP';
$string['role_ecousp_trainer_desc'] = 'Formateur accepté par le COUSP : crée ses formations depuis Mon espace, en devient l\'enseignant, note ses apprenants et leur délivre certificats ou diplômes. N\'a pas accès à l\'administration du site. Ses formations ne sont visibles qu\'après validation.';
$string['trainer_alreadydecided'] = 'Cette demande a déjà été traitée.';
$string['trainer_become'] = 'Devenir formateur';
$string['trainer_cannotrequest'] = 'Vous êtes déjà formateur, ou une demande est déjà en attente.';
$string['trainer_courseidea'] = 'Formation que vous souhaitez créer';
$string['trainer_courseidea_help'] = 'Un titre provisoire suffit, par exemple « Investigation d\'une épidémie de choléra ».';
$string['trainer_expertise'] = 'Domaines d\'expertise et expérience';
$string['trainer_expertise_help'] = 'Vos domaines (surveillance, laboratoire, PCI, logistique…), vos diplômes et vos expériences de formation.';
$string['trainer_intro'] = 'Les formateurs conçoivent et animent les formations d\'e-COUSP depuis leur espace, sans accès à l\'administration de la plateforme.';
$string['trainer_invite_follow'] = 'Voir ma demande';
$string['trainer_invite_pending'] = 'Votre demande pour devenir formateur est en cours d\'examen.';
$string['trainer_invite_text'] = 'Vous êtes expert en santé publique ? Proposez vos formations sur e-COUSP.';
$string['trainer_invite_title'] = 'Enseigner sur e-COUSP';
$string['trainer_motivation'] = 'Pourquoi voulez-vous enseigner sur e-COUSP ?';
$string['trainer_msg_approved_body'] = 'Bonjour {$a->firstname},

Votre demande est acceptée : vous êtes maintenant formateur sur e-COUSP.
{$a->comment}

Créez votre première formation depuis votre espace formateur :
{$a->url}';
$string['trainer_msg_approved_subject'] = 'Vous êtes formateur sur e-COUSP';
$string['trainer_msg_rejected_body'] = 'Bonjour {$a->firstname},

Votre demande pour devenir formateur n\'a pas été acceptée pour le moment.

Motif : {$a->comment}

Vous pouvez compléter votre demande et l\'envoyer de nouveau :
{$a->url}';
$string['trainer_msg_rejected_subject'] = 'Votre demande de formateur sur e-COUSP';
$string['trainer_msg_request_body'] = '{$a->name} ({$a->organisation}) demande à devenir formateur.
Formation envisagée : {$a->courseidea}

Examiner la demande :
{$a->url}';
$string['trainer_msg_request_subject'] = 'Demande de formateur : {$a->name}';
$string['trainer_msg_revoked_body'] = 'Bonjour {$a->firstname},

Votre droit de créer des formations sur e-COUSP a été retiré.

Motif : {$a->comment}

Les formations dont vous êtes l\'enseignant restent accessibles. Pour toute question, contactez le COUSP.';
$string['trainer_msg_revoked_subject'] = 'Votre rôle de formateur sur e-COUSP';
$string['trainer_norole'] = 'Le rôle « Formateur e-COUSP » n\'existe pas : lancez la mise à jour de la plateforme.';
$string['trainer_organisation'] = 'Organisation';
$string['trainer_pending_text'] = 'Demande envoyée le {$a}. Vous recevrez un message dès qu\'elle sera examinée par le COUSP.';
$string['trainer_pending_title'] = 'Votre demande est en cours d\'examen';
$string['trainer_position'] = 'Fonction';
$string['trainer_rejected_notice'] = 'Votre précédente demande n\'a pas été acceptée. Motif : {$a}. Vous pouvez la compléter et l\'envoyer de nouveau.';
$string['trainer_revoked_notice'] = 'Votre rôle de formateur a été retiré. Motif : {$a}. Vous pouvez faire une nouvelle demande.';
$string['trainer_send'] = 'Envoyer ma demande';
$string['trainer_sent'] = 'Votre demande est envoyée. Le COUSP vous répondra par message.';
$string['trainer_space'] = 'Espace formateur';
$string['trainer_step1'] = 'Vous envoyez cette demande.';
$string['trainer_step2'] = 'Le COUSP l\'examine et vous répond par message.';
$string['trainer_step3'] = 'Une fois accepté, vous créez vos formations depuis Mon espace > Espace formateur.';
$string['trainers_approve'] = 'Accepter';
$string['trainers_approved'] = 'Demande acceptée : la personne est maintenant formateur.';
$string['trainers_comment'] = 'Message à la personne (obligatoire pour un refus)';
$string['trainers_courses'] = '{$a} formation(s)';
$string['trainers_decided'] = 'Refus et retraits récents';
$string['trainers_intro'] = 'Les personnes acceptées deviennent « Formateur e-COUSP » : elles créent leurs formations depuis Mon espace, sans accès à l\'administration. Leurs formations passent par le circuit de validation avant publication.';
$string['trainers_list'] = 'Formateurs';
$string['trainers_none'] = 'Aucun formateur accepté pour le moment.';
$string['trainers_nopending'] = 'Aucune demande en attente.';
$string['trainers_pending'] = 'Demandes en attente';
$string['trainers_reject'] = 'Refuser';
$string['trainers_rejected'] = 'Demande refusée. La personne est informée du motif.';
$string['trainers_revoke'] = 'Retirer le rôle';
$string['trainers_revoked'] = 'Le rôle de formateur est retiré.';
$string['trainers_revokereason'] = 'Motif (envoyé à la personne)';
$string['trainers_status_rejected'] = 'Refusée';
$string['trainers_status_revoked'] = 'Rôle retiré';
$string['trainers_title'] = 'Demandes de formateur';
$string['verify_doctype'] = 'Document';
$string['trainers_grant'] = 'Nommer formateur';
$string['trainers_grant_help'] = 'La personne doit déjà avoir un compte sur e-COUSP. Elle reçoit un message et trouve son espace formateur dans Mon espace.';
$string['trainers_grant_label'] = 'Nommer directement un formateur, par son adresse e-mail';
$string['trainers_grant_notfound'] = 'Aucun compte unique trouvé avec l\'adresse {$a}. La personne doit d\'abord créer son compte.';
$string['trainers_granted'] = 'La personne est maintenant formateur.';
$string['diploma_number'] = 'Diplôme n°';
$string['settings_signup'] = 'Inscription';
$string['signupconfirmemail'] = 'Confirmer l\'adresse e-mail des nouveaux comptes';
$string['signupconfirmemail_desc'] = 'Coché, un nouveau compte doit cliquer sur le lien de l\'e-mail de confirmation avant de se connecter. À décocher tant que la plateforme ne peut pas encore envoyer d\'e-mails : les comptes sont alors créés et connectés tout de suite.';
