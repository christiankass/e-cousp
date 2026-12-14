# 9. Préparer la mise en ligne

La mise en ligne est prévue plus tard. Ce document liste ce qu'il faudra décider et faire ce jour-là, pour que rien ne soit oublié. Il sera complété par la configuration de production (prochaine étape technique du projet).

## Ce qui n'existe pas encore

Le fichier `docker-compose.yml` actuel est un environnement de **développement** :

- les dossiers des plugins sont montés depuis le PC (modifiables à chaud) ;
- Mailpit capture les e-mails ;
- il n'y a ni HTTPS, ni sauvegarde automatique, ni supervision.

La production demandera un fichier Compose dédié (images figées, sans montage de code ni Mailpit), un proxy HTTPS, des sauvegardes chiffrées et une supervision. Ces éléments restent à développer.

## Décisions à prendre côté COUSP

| Décision | Options et remarques |
| --- | --- |
| Hébergeur et région du serveur | Serveur virtuel (VPS) avec 4 processeurs, 8 Go de mémoire, 100 Go de disque pour démarrer. Une région proche de la RDC et de l'Europe réduit les temps de réponse ; un CDN aide les apprenants hors de la RDC |
| Nom de domaine | Par exemple `ecousp.cd` ou un sous-domaine du site de l'INSP ; détermine `MOODLE_WWWROOT` et l'adresse d'expédition des e-mails |
| Service d'envoi des e-mails | Serveur de messagerie de l'INSP ou service transactionnel (voir [email.md](email.md)) |
| Validation juridique et fiscale des paiements | Préalable à l'activation des paiements réels |
| Compte marchand PawaPay | Ouverture du compte, contrat, jeton API de production |
| Prix des formations payantes | Le prix du cours RSI (10 $US) est une proposition à confirmer |
| Classe virtuelle | BigBlueButton ou Jitsi, si des classes virtuelles sont prévues |
| Politique de confidentialité et conditions d'utilisation | Textes à valider puis à publier dans Moodle (Administration du site > Utilisateurs > Confidentialité et politiques) |

## Liste de contrôle technique

### Serveur et réseau

- [ ] Serveur à jour, pare-feu ouvert seulement sur les ports 22 (SSH par clé), 80 et 443.
- [ ] Docker et Docker Compose installés.
- [ ] Nom de domaine pointé vers le serveur.
- [ ] Proxy HTTPS (certificat Let's Encrypt renouvelé automatiquement) devant le service `web`, et `MOODLE_SSLPROXY=1`.
- [ ] `MOODLE_WWWROOT=https://<domaine>` (sans `/` final).

### Configuration

- [ ] `.env` de production avec des mots de passe longs et uniques (base, administrateur), jamais versionné.
- [ ] Mailpit retiré ; vrai serveur SMTP configuré et testé avec `test_email.php` ; enregistrements SPF, DKIM et DMARC du domaine.
- [ ] Paquet de langue français présent (il est installé dans l'image) ; langue par défaut français, anglais disponible.
- [ ] Fuseau horaire par défaut `Africa/Kinshasa` ; chacun garde le sien.
- [ ] Authentification à deux facteurs imposée aux rôles à privilèges.
- [ ] Mode débogage désactivé (Administration du site > Développement > Débogage).
- [ ] Sources des cours jamais servies par le serveur web : Nginx bloque `/local/ecousp/courses/`, `/local/ecousp/cli/`, `/local/ecousp/tests/` et les fichiers `.gift` (ils contiennent les réponses des évaluations). Sous IIS, ajouter les mêmes interdictions (filtrage des demandes, « séquences d'URL refusées »).
- [ ] Rapport de sécurité de Moodle vérifié : *Administration du site > Rapports > Vérifications de sécurité* (aucun point critique).

### Contenus et données

- [ ] **Aucun** script `demo*.php` lancé en production (ils refusent désormais de tourner sur une adresse qui n'est pas `localhost`, `*.local` ou `*.test`).
- [ ] Cours du COUSP importés avec `import_courses.php`.
- [ ] Réglages des certificats vérifiés (émetteur, signataire, fonction).
- [ ] Photo d'accueil et liste des partenaires réglées dans le thème.
- [ ] Comptes des relecteurs, responsables pédagogiques et coordonnateurs provinciaux créés, avec leur province.

### Paiements

Ordre recommandé (détails dans [paiements.md](paiements.md)) :

1. [ ] Essais complets avec le prestataire « PawaPay – bac à sable (sandbox) » et le jeton API de test.
2. [ ] Validation juridique et fiscale obtenue.
3. [ ] Cocher « Activer les paiements réels » dans les réglages du plugin e-COUSP. À partir de là, un compte de paiement resté en « Simulation » ou en « bac à sable » **refuse** les paiements (sinon les formations payantes deviendraient gratuites).
4. [ ] Choisir « PawaPay (paiements réels) » et saisir le jeton API de production.
5. [ ] Adresse de notification `https://<domaine>/payment/gateway/ecousp/notify.php` enregistrée dans le tableau de bord PawaPay.
6. [ ] Premier paiement réel d'un petit montant, vérifié dans le registre des paiements et chez PawaPay.

### Sauvegardes

- [ ] Sauvegarde quotidienne de la base (`pg_dump`) et de `moodledata`, **chiffrée** (par exemple avec restic).
- [ ] Copie hors du serveur, plus une copie locale au COUSP.
- [ ] Conservation : 7 jours, 4 semaines, 12 mois.
- [ ] **Test de restauration** sur un autre serveur avant l'ouverture, puis chaque trimestre.

### Supervision

- [ ] Alerte si le site ne répond plus (sonde HTTP externe).
- [ ] Alerte si le service `cron` s'arrête ou si une tâche planifiée échoue de façon répétée.
- [ ] Surveillance de l'espace disque.
- [ ] Mises à jour de sécurité de Moodle 4.5 appliquées chaque mois (reconstruction de l'image).

## Recette avant ouverture

Sur l'environnement de production, avant d'annoncer la plateforme :

1. Créer un compte apprenant depuis un téléphone, confirmer l'e-mail.
2. Suivre une formation gratuite jusqu'au certificat ; vérifier le certificat en scannant son code QR depuis un autre téléphone.
3. Payer une formation par mobile money (petit montant), vérifier le reçu et l'inscription.
4. Faire passer une formation par tout le circuit de validation.
5. Vérifier le tableau de bord global et un tableau de bord provincial.
6. Restaurer une sauvegarde sur un serveur de test.
