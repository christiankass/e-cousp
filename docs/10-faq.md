# 10. Questions fréquentes et dépannage

## Apprenants

**Je n'ai pas reçu l'e-mail de confirmation.**
Regarder dans les courriers indésirables, puis attendre quelques minutes. Si rien n'arrive, réessayer avec « Mot de passe oublié » ou contacter le support. Sur un poste de test, les e-mails sont dans Mailpit (http://localhost:8025).

**Mon nom est mal écrit sur le certificat.**
Le nom est figé au moment de la délivrance, et la plateforme ne délivre qu'un certificat par personne et par formation : la réédition sous un nom corrigé n'est pas encore prévue. D'où l'importance de vérifier son nom dans **Profil > Modifier le profil** avant de terminer une formation. En cas d'erreur, contacter le support.

**J'ai terminé toutes les leçons mais je n'ai pas de certificat.**
Vérifier que tous les quiz obligatoires sont **réussis** (note au moins égale au seuil), pas seulement tentés. Le certificat arrive en général en quelques minutes, au plus tard dans l'heure. S'il manque toujours, le formateur peut vérifier le rapport d'achèvement de la formation.

**Mon paiement est resté « en attente ».**
Il est vérifié automatiquement toutes les 10 minutes. S'il n'a pas été confirmé sur le téléphone, il est annulé après 24 heures et aucune somme n'est prélevée. On peut alors payer à nouveau.

**Je ne trouve pas une formation dont on m'a parlé.**
Elle est peut-être **réservée** (visible seulement des personnes inscrites par le COUSP ou la coordination provinciale), pas encore publiée, ou dans une autre langue : vérifier les filtres du catalogue.

**Comment prouver mon certificat à un employeur ?**
Lui donner le **lien de vérification** (Mon espace > Mes certificats) ou lui demander de scanner le code QR du PDF.

## Formateurs

**Ma formation n'apparaît pas dans le catalogue.**
Elle doit être **publiée** par le circuit de validation (Plus > Validation institutionnelle). Une formation en brouillon ou en relecture est invisible.

**Je veux corriger une formation déjà publiée.**
Les petites corrections (faute de frappe) se font directement. Pour une modification de fond, **Lancer une révision** : la formation repasse en brouillon et refait le circuit.

**Les apprenants terminent mais n'ont pas de certificat.**
Vérifier les réglages d'achèvement : chaque activité obligatoire doit avoir une condition d'achèvement, et la page **Achèvement de cours** doit les exiger.

**Je ne vois pas le champ Prix dans la fiche catalogue.**
Il n'apparaît que pour l'accès **Payante** ou **Mixte**.

## Coordonnateurs

**Le menu « Suivi des apprenants » n'apparaît pas.**
Le rôle de coordonnateur provincial doit être attribué **au niveau du système**, pas dans une formation ni une catégorie.

**Le tableau de bord me demande ma province.**
La renseigner dans son profil (catégorie COUSP).

**Un apprenant n'apparaît pas dans ma province.**
Son profil doit indiquer le pays RDC et la bonne province. Les cohortes se mettent à jour à chaque modification du profil et chaque nuit.

## Administrateurs et informaticiens

**La plateforme ne répond pas sur http://localhost:8085.**
Vérifier que Docker Desktop est démarré, puis `docker compose ps` : tous les services doivent être « running ». Sinon `docker compose up -d`. Vérifier que `MOODLE_HTTP_PORT` et `MOODLE_WWWROOT` de `.env` utilisent le même port.

**Message « Votre base de données doit être mise à niveau ».**
```powershell
docker compose exec --user www-data php php admin/cli/upgrade.php --non-interactive
```

**Les changements de code ou de style n'apparaissent pas.**
```powershell
docker compose exec --user www-data php php admin/cli/purge_caches.php
```
Puis recharger la page avec Ctrl+F5.

**Images, logo ou icônes cassés.**
Reconstruire les images (`docker compose up -d --build`) puis vider les caches. Cause connue et corrigée : Nginx doit tourner sous `www-data` pour lire `moodledata`.

**Les e-mails réels ne partent pas.**
Lancer `test_email.php --to=... --verbose` et suivre le tableau des erreurs de [email.md](email.md).

**Les certificats, les cohortes ou les vérifications de paiements ne se font plus.**
Le service `cron` est probablement arrêté : `docker compose ps`, puis `docker compose up -d cron`. Consulter `docker compose logs cron`.

**Pourquoi certains libellés sont en anglais sur les captures ?**
Les captures ont été faites sur un poste de test sans paquet de langue française. Sur une installation normale (image Docker du dépôt), tout est en français.

**Je veux repartir d'une base vide.**
```powershell
docker compose down -v
docker compose up -d --build
```
Puis relancer `MSYS_NO_PATHCONV=1 ./scripts/install.sh` dans Git Bash. **Toutes les données sont effacées.**

**Comment savoir quelle version est installée ?**
Administration du site > Plugins > Vue d'ensemble des plugins : versions de `local_ecousp`, `theme_ecousp` et `paygw_ecousp`.
