<?php
// Configuration Moodle e-COUSP RDC : toutes les valeurs viennent de l'environnement.
// Aucun secret ne doit être écrit dans ce fichier.

unset($CFG);
global $CFG;
$CFG = new stdClass();

$CFG->dbtype    = 'pgsql';
$CFG->dblibrary = 'native';
$CFG->dbhost    = getenv('MOODLE_DB_HOST') ?: 'db';
$CFG->dbname    = getenv('MOODLE_DB_NAME') ?: 'moodle';
$CFG->dbuser    = getenv('MOODLE_DB_USER') ?: 'moodle';
$CFG->dbpass    = getenv('MOODLE_DB_PASSWORD') ?: '';
$CFG->prefix    = 'mdl_';
$CFG->dboptions = [
    'dbpersist' => 0,
    'dbport' => 5432,
];

$CFG->wwwroot  = getenv('MOODLE_WWWROOT') ?: 'http://localhost:8080';
$CFG->dataroot = '/var/www/moodledata';
$CFG->admin    = 'admin';
$CFG->directorypermissions = 02770;

if (getenv('MOODLE_SSLPROXY') === '1') {
    $CFG->sslproxy = true;
}

// Sessions et cache applicatif dans Redis.
$redishost = getenv('MOODLE_REDIS_HOST');
if ($redishost) {
    $CFG->session_handler_class = '\core\session\redis';
    $CFG->session_redis_host = $redishost;
    $CFG->session_redis_port = 6379;
    $CFG->session_redis_prefix = 'ecousp_sess_';
    $CFG->session_redis_acquire_lock_timeout = 120;
    $CFG->session_redis_lock_expire = 7200;
}

// Paquets de langue (fr) intégrés à l'image, hors du volume moodledata.
$CFG->langotherroot = '/var/www/langpacks';

// Nginx sert directement les fichiers de moodledata.
$CFG->xsendfile = 'X-Accel-Redirect';
$CFG->xsendfilealiases = ['/dataroot/' => $CFG->dataroot];

// Envoi des e-mails (confirmation d'inscription, mot de passe oublié, notifications).
// En local, Mailpit capture tous les messages : http://localhost:8025.
$smtphost = getenv('MOODLE_SMTP_HOST');
if ($smtphost) {
    $CFG->smtphosts = $smtphost;
    $CFG->smtpuser = getenv('MOODLE_SMTP_USER') ?: '';
    $CFG->smtppass = getenv('MOODLE_SMTP_PASSWORD') ?: '';
    $CFG->smtpsecure = getenv('MOODLE_SMTP_SECURE') ?: '';
    $CFG->smtpauthtype = $CFG->smtpuser !== '' ? 'LOGIN' : '';
}
$CFG->noreplyaddress = getenv('MOODLE_NOREPLY_ADDRESS') ?: 'noreply@ecousp.local';

// Le cron est exécuté par le conteneur dédié, jamais depuis le navigateur.
$CFG->cronclionly = true;

// Durcissement : pas d'installation de plugins depuis l'interface web.
$CFG->disableupdateautodeploy = true;
// Durcissement : les chemins des programmes externes (ghostscript, du, etc.) ne sont
// réglables que dans ce fichier, jamais depuis l'administration (risque d'exécution de code).
$CFG->preventexecpath = true;
$CFG->pathtogs = '/usr/bin/gs';

require_once(__DIR__ . '/lib/setup.php');
