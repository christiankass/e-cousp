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
 * Sends one test e-mail with the site's e-mail settings, to check the SMTP server.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params(['help' => false, 'to' => '', 'verbose' => false], ['h' => 'help', 'v' => 'verbose']);
if ($options['help'] || $unrecognised || !validate_email($options['to'])) {
    echo "Envoie un e-mail de test avec les réglages SMTP du site.\n"
        . "Sends a test e-mail with the site's SMTP settings.\n\n"
        . "Usage: php local/ecousp/cli/test_email.php --to=vous@exemple.org [--verbose]\n"
        . "  --verbose  affiche le dialogue avec le serveur SMTP / shows the SMTP dialogue\n";
    exit($options['help'] ? 0 : 1);
}

if (!empty($CFG->noemailever)) {
    cli_error("noemailever est activé dans config.php : aucun e-mail ne peut partir.");
}
if ($options['verbose']) {
    // Moodle only traces SMTP when both settings are on; debugdeveloper is computed at startup.
    $CFG->debugsmtp = true;
    $CFG->debug = DEBUG_DEVELOPER;
    $CFG->debugdeveloper = true;
    $CFG->debugdisplay = 1;
    // Hide what the client sends after the SMTP commands: the login and password, in base64.
    ob_start(function (string $output): string {
        return preg_replace(
            '/(CLIENT -> SERVER: )(?!(?:EHLO|HELO|STARTTLS|AUTH|MAIL|RCPT|DATA|QUIT|RSET)\b)\S.*$/m',
            '$1[masqué / hidden]',
            $output
        );
    }, 1);
}

$server = empty($CFG->smtphosts) ? 'PHP mail()' : $CFG->smtphosts;
cli_writeln("Serveur / server : {$server}" . (empty($CFG->smtpsecure) ? '' : " ({$CFG->smtpsecure})"));
cli_writeln("Expéditeur / from : {$CFG->noreplyaddress}");
cli_writeln("Destinataire / to : {$options['to']}");

$recipient = \core_user::get_noreply_user();
$recipient->id = -99;
$recipient->email = $options['to'];
$recipient->firstname = 'Test';
$recipient->lastname = 'e-COUSP';
$recipient->mailformat = 1;
$recipient->emailstop = 0;
$recipient->auth = 'manual';
$recipient->deleted = 0;
$recipient->suspended = 0;

$site = format_string($SITE->fullname);
$subject = "{$site} : e-mail de test";
$body = "Cet e-mail confirme que {$site} peut envoyer des messages.\n"
    . "This e-mail confirms that {$site} can send messages.\n\n" . userdate(time());

if (email_to_user($recipient, \core_user::get_noreply_user(), $subject, $body)) {
    cli_writeln("OK : e-mail remis au serveur. Vérifiez la boîte de réception et les courriers indésirables.");
    exit(0);
}
cli_writeln('');
cli_writeln("Causes fréquentes / common causes :");
cli_writeln("  - Gmail : MOODLE_SMTP_PASSWORD doit être un mot de passe d'application (16 lettres, sans espaces).");
cli_writeln("  - Identifiant ou mot de passe faux (réponse 535 en mode --verbose).");
cli_writeln("  - Port 587 bloqué par le pare-feu ou l'antivirus (pas de réponse 220 en mode --verbose).");
cli_writeln("  - Après une modification de .env : relancer « docker compose up -d ».");
cli_error("Échec de l'envoi. Relancez avec --verbose pour voir la réponse du serveur SMTP.");
