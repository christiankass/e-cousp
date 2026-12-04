# 1. Présentation générale

## À quoi sert e‑COUSP RDC

e‑COUSP RDC est la plateforme de formation en ligne du Centre des Opérations d'Urgences de Santé Publique (COUSP), rattaché à l'Institut national de santé publique (INSP) de la RDC. Elle forme les agents de santé, les équipes de riposte et les partenaires à la préparation et à la réponse aux urgences sanitaires : système de gestion des incidents, Règlement sanitaire international, surveillance, épidémies (choléra, Ebola, mpox), communication sur les risques.

Elle vise un public **national et international** :

- les agents de santé et les équipes de riposte des 26 provinces de la RDC ;
- les partenaires (OMS, ONG, organisations internationales) et les apprenants hors de la RDC.

Elle est bilingue français et anglais, fonctionne sur ordinateur et sur téléphone, et chaque utilisateur voit les dates dans son propre fuseau horaire.

![Page d'accueil](images/accueil.jpg)

## Ce que fait la plateforme

| Fonction | En bref | Guide |
| --- | --- | --- |
| Accueil et catalogue public | Page d'accueil institutionnelle, catalogue filtrable (thématique, langue, niveau, format, accès), fiche de présentation de chaque formation | [Apprenant](03-guide-apprenant.md) |
| Inscription courte | Création de compte en une page (e-mail, mot de passe, nom, pays, organisation), confirmation par e-mail | [Apprenant](03-guide-apprenant.md) |
| Mon espace | Formations en cours et terminées, certificats, paiements ; espace formateur pour ceux qui enseignent | [Apprenant](03-guide-apprenant.md), [Formateur](04-guide-formateur.md) |
| Cours du COUSP | Leçons, quiz, études de cas, évaluation finale ; rédigés en fichiers et importés par une commande | [Formateur](04-guide-formateur.md), [contenus.md](contenus.md) |
| Validation institutionnelle | Circuit brouillon → relecture scientifique → validation pédagogique → approbation → publication → archivage | [Validation](05-guide-validation.md) |
| Certificats avec code QR | Délivrés automatiquement à l'achèvement, vérifiables par n'importe qui sur une page publique | [Apprenant](03-guide-apprenant.md), [Administrateur](07-guide-administrateur.md) |
| Paiements | Formations payantes en USD ou CDF par mobile money (M-Pesa, Orange Money, Airtel Money) ; mode test par défaut, paiements réels avec PawaPay après validation juridique et fiscale | [paiements.md](paiements.md) |
| Provinces et cohortes | Province facultative dans le profil des personnes en RDC, cohortes provinciales tenues à jour automatiquement | [Administrateur](07-guide-administrateur.md) |
| Tableaux de bord | Suivi par pays, par province et par formation, liste des apprenants à relancer | [Suivi](06-guide-suivi.md) |

## Les profils

| Profil | Ce qu'il fait sur la plateforme | Rôle Moodle |
| --- | --- | --- |
| Visiteur | Parcourt l'accueil et le catalogue, vérifie un certificat | Invité |
| Apprenant | S'inscrit, suit des formations, passe les quiz, obtient des certificats, paie les formations payantes | Étudiant |
| Formateur | Crée et anime des formations, remplit la fiche catalogue, soumet à validation, suit ses apprenants | Enseignant |
| Relecteur scientifique | Relit le contenu des formations soumises, les accepte ou les refuse avec commentaire | Relecteur scientifique (`ecousp_reviewer`) |
| Responsable pédagogique COUSP | Valide et approuve les formations, publie, consulte les statistiques nationales | Responsable pédagogique COUSP (`ecousp_pedagogicallead`) |
| Coordonnateur provincial | Suit les apprenants de sa province et relance les inactifs | Coordonnateur provincial de formation (`ecousp_provcoordinator`) |
| Administrateur fonctionnel | Gère les comptes, les cohortes, les certificats et le registre des paiements | Gestionnaire |
| Administrateur technique | Installe, met à jour, règle la plateforme | Administrateur du site |

Une même personne peut cumuler plusieurs profils (par exemple formatrice dans une formation et apprenante dans une autre).

## Le parcours type d'une formation

1. Un formateur crée la formation (ou l'équipe pédagogique l'importe depuis les fichiers du dépôt).
2. Il remplit la **fiche catalogue** : langue, accès (gratuit, payant, mixte, réservé), format, niveau, durée, public cible, prix.
3. Il la **soumet à validation**. Le relecteur scientifique, puis le responsable pédagogique, puis l'approbation institutionnelle se succèdent.
4. Une fois **publiée**, la formation apparaît dans le catalogue.
5. Les apprenants s'inscrivent (ou paient puis sont inscrits), suivent les leçons, réussissent les quiz.
6. Quand toutes les activités obligatoires sont terminées, Moodle marque la formation comme achevée et le **certificat avec code QR** est délivré automatiquement.
7. Les coordonnateurs suivent la progression dans les **tableaux de bord** et relancent les apprenants inactifs.

## Sur quoi elle repose

La plateforme est construite sur **Moodle 4.5 LTS** (logiciel libre, maintenu jusqu'en octobre 2027), avec trois extensions propres au COUSP :

- `local_ecousp` : catalogue, Mon espace, validation, provinces et cohortes, tableaux de bord, certificats, import des cours ;
- `theme_ecousp` : identité visuelle « institutionnel clair » (blanc, bleu #0A58CA, police Inter, logo INSP), page d'accueil ;
- `paygw_ecousp` : paiement des formations par mobile money.

Le choix de Moodle plutôt qu'un développement sur mesure est expliqué dans [architecture.md](architecture.md) et dans le [document de cadrage technique](https://claude.ai/artifact/6gnycB9HhNZgAso2E9GDSy).

## État actuel

La plateforme fonctionne en local (poste de développement Windows). La **mise en ligne** est prévue plus tard ; la liste de ce qu'il faudra faire ce jour-là est dans [Préparer la mise en ligne](09-mise-en-ligne.md). Les paiements réels restent désactivés tant que la validation juridique et fiscale du COUSP n'est pas faite.

Contenus disponibles : deux cours complets (Système de gestion des incidents, gratuit ; Règlement sanitaire international, payant) et quatre plans de cours en brouillon (SIMR, choléra, Ebola et mpox, communication sur les risques). Voir [contenus.md](contenus.md).
