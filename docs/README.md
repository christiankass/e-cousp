# Documentation e‑COUSP RDC

Documentation complète de la plateforme de formation e‑COUSP RDC, l'Académie des Urgences de Santé Publique du Centre des Opérations d'Urgences de Santé Publique (COUSP) de la République Démocratique du Congo.

Elle s'adresse à quatre publics : les personnes qui **utilisent** la plateforme (apprenants, formateurs), celles qui **pilotent** la formation (relecteurs, responsables pédagogiques, coordonnateurs provinciaux), celles qui **l'administrent** et celles qui **la font évoluer** (développeurs, informaticiens).

## Sommaire

| N° | Document | Pour qui | Contenu |
| --- | --- | --- | --- |
| 1 | [Présentation générale](01-presentation.md) | Tous | À quoi sert la plateforme, ce qu'elle fait, qui fait quoi |
| 2 | [Installation et démarrage local](02-installation.md) | Informaticien | Installer sur un PC Windows avec Docker, mettre à jour, sauvegarder, dépanner |
| 3 | [Guide de l'apprenant](03-guide-apprenant.md) | Apprenant | Créer son compte, suivre une formation, payer, obtenir son certificat |
| 4 | [Guide du formateur](04-guide-formateur.md) | Formateur | Créer une formation, remplir la fiche catalogue, fixer le prix, soumettre à validation, suivre ses apprenants |
| 5 | [Guide de la validation institutionnelle](05-guide-validation.md) | Relecteur, responsable pédagogique | Le circuit en six étapes, qui fait quoi, les écrans |
| 6 | [Guide du suivi des apprenants](06-guide-suivi.md) | Coordonnateur provincial, responsable pédagogique | Tableaux de bord, apprenants à relancer, exports |
| 7 | [Guide de l'administrateur](07-guide-administrateur.md) | Administrateur fonctionnel et technique | Réglages, rôles, comptes, cohortes, certificats, paiements, thème, tâches planifiées |
| 8 | [Référence technique](08-reference-technique.md) | Développeur | Architecture, plugins, tables, capacités, événements, scripts, tests |
| 9 | [Préparer la mise en ligne](09-mise-en-ligne.md) | Informaticien, direction | Liste de contrôle pour la production |
| 10 | [Questions fréquentes et dépannage](10-faq.md) | Tous | Réponses courtes aux problèmes courants |
| 11 | [Déployer sur un serveur (VPS)](11-deploiement-vps.md) | Informaticien | Installer la production sur un VPS Ubuntu en une commande, HTTPS, sauvegardes, mises à jour, restauration |
| 12 | [Installer sur Windows Server](12-installation-windows-server.md) | Informaticien | Installation native (IIS, PHP, PostgreSQL) à côté d'autres applications, sans Docker |
| – | [Glossaire](glossaire.md) | Tous | Les termes du COUSP et de Moodle utilisés dans cette documentation |

## Documents thématiques

Ces documents détaillent un sujet précis ; les guides ci-dessus y renvoient.

| Document | Sujet |
| --- | --- |
| [architecture.md](architecture.md) | Choix de Moodle, correspondance des profils et des rôles, circuit de validation |
| [contenus.md](contenus.md) | Rédiger et importer les cours du COUSP (fichiers `course.json`, leçons HTML, quiz GIFT) |
| [paiements.md](paiements.md) | Paiements mobile money, mode test, passage aux paiements réels avec PawaPay, sécurité |
| [email.md](email.md) | Brancher un vrai serveur d'envoi d'e-mails (Gmail pour un essai, production) |
| [DESIGN.md](DESIGN.md) | Système de design : couleurs, typographie, composants (aperçu : [design-preview.html](design-preview.html)) |

## Conventions

- Les commandes sont données pour **PowerShell sous Windows**, lancées depuis le dossier du dépôt (`D:\vide\e-cousp` sur le poste de développement actuel). Elles fonctionnent aussi telles quelles dans un terminal Linux ou macOS.
- Les chemins de menus sont écrits ainsi : **Administration du site > Plugins > Plugins locaux > e-COUSP**.
- Les captures d'écran sont dans [images/](images/). Certaines viennent d'un poste de test sans paquet de langue française : quelques libellés de Moodle y apparaissent en anglais, alors qu'ils sont en français sur une installation normale.
- Les comptes, formations et paiements visibles sur les captures sont **fictifs**.

> e‑COUSP RDC est une plateforme de **formation**. Elle ne doit jamais contenir de données de patients, de listes nominatives de cas ni d'informations opérationnelles réelles non validées.
