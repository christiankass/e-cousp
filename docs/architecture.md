# Architecture e‑COUSP RDC

Résumé du [document de cadrage technique](https://claude.ai/artifact/6gnycB9HhNZgAso2E9GDSy), validé le 8 novembre 2026 sur le choix de Moodle.

## Choix de la pile

Moodle 4.5 LTS (correctifs de sécurité jusqu'en octobre 2027) couvre nativement SCORM 1.2 et 2004, les rôles par contexte, les quiz et devoirs, les parcours conditionnels, LTI 1.3, l'authentification multifacteur, les paiements et l'application mobile hors ligne. Le développement spécifique se limite aux plugins COUSP.

Point de vigilance : le séquencement avancé de SCORM 2004 n'est que partiellement pris en charge par Moodle. Les packages produits par les outils auteurs du COUSP doivent être testés en phase de conception.

## Correspondance des profils

| Profil (cahier des charges § 4) | Rôle Moodle | Contexte d'attribution |
| --- | --- | --- |
| Visiteur | Invité | Site |
| Apprenant | Étudiant (`student`) | Cours, via inscription ou cohorte |
| Formateur | Enseignant (`editingteacher`) | Cours |
| Coordonnateur provincial | `ecousp_provcoordinator` | Système ; voit la province indiquée dans son profil |
| Relecteur scientifique | `ecousp_reviewer` | Catégorie ou cours |
| Responsable pédagogique COUSP | `ecousp_pedagogicallead` | Site ou catégorie |
| Administrateur fonctionnel | Gestionnaire (`manager`) | Site |
| Administrateur technique | Administrateur du site | Site |

L'authentification à deux facteurs (`tool_mfa`, natif) doit être imposée aux quatre derniers rôles.

## Circuit de validation

```
brouillon ──soumettre──▶ soumis ──relecture OK──▶ relu ──validation──▶ validé ──approbation──▶ approuvé ──publier──▶ publié ──archiver──▶ archivé
    ▲                      │                      │                      │                                         │                    │
    └──── refus (commentaire obligatoire) ────────┴──────────────────────┘                                         │                    │
    └──────────────────────────────────── réviser (commentaire obligatoire) ───────────────────────────────────────┘                    │
    └──────────────────────────────────── restaurer ────────────────────────────────────────────────────────────────────────────────────┘
```

| Action | Capacité requise |
| --- | --- |
| Soumettre, réviser | `local/ecousp:submitforreview` |
| Relecture (accepter, refuser) | `local/ecousp:review` |
| Validation pédagogique | `local/ecousp:validate` |
| Approbation, publication, archivage, restauration | `local/ecousp:approve` |

## Environnements

Développement (ce `docker-compose.yml`), recette et production sont séparés, avec des bases et des volumes distincts. La production ajoute la terminaison TLS, les sauvegardes chiffrées quotidiennes hors serveur avec copie locale au COUSP, et la supervision.
