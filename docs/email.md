# Envoi des e-mails

Moodle envoie des e-mails pour l'activation des comptes, le mot de passe oublié et les notifications. Tout se règle dans le fichier `.env`, sans toucher au code.

| Situation | Réglage | Où arrivent les e-mails |
| --- | --- | --- |
| Essais sur un PC (par défaut) | `MOODLE_SMTP_HOST` vide | Dans Mailpit, http://localhost:8025. Rien ne sort de la machine. |
| Essai avec de vraies boîtes | Un compte Gmail (option A) | Dans la vraie boîte du destinataire |
| Production | Un service d'envoi ou le serveur de messagerie de l'institution (option B) | Dans la vraie boîte du destinataire |

## Option A : Gmail, pour un essai

Convient pour quelques dizaines d'e-mails par jour, pas pour la production (Google limite à environ 500 envois par jour et peut bloquer un envoi en masse).

1. Sur le compte Google qui enverra les e-mails, activer la validation en deux étapes.
2. Créer un mot de passe d'application : https://myaccount.google.com/apppasswords (nom : `e-COUSP`). Google affiche 16 lettres : les copier sans espaces.
3. Dans `.env` :

```ini
MOODLE_SMTP_HOST=smtp.gmail.com:587
MOODLE_SMTP_SECURE=tls
MOODLE_SMTP_USER=adresse.envoi@gmail.com
MOODLE_SMTP_PASSWORD=les16lettresdumotdepasse
MOODLE_NOREPLY_ADDRESS=adresse.envoi@gmail.com
```

`MOODLE_NOREPLY_ADDRESS` doit être l'adresse Gmail elle-même, sinon Gmail la remplace.

## Option B : production

Utiliser une adresse du domaine de l'institution (par exemple `noreply@ecousp.cd`), envoyée par :

- le serveur de messagerie de l'INSP ou du ministère, si le service informatique fournit un accès SMTP ;
- ou un service d'envoi transactionnel (Brevo, Mailjet, Amazon SES…), qui fournit un serveur SMTP, un identifiant et une clé.

```ini
MOODLE_SMTP_HOST=smtp.fournisseur.example:587
MOODLE_SMTP_SECURE=tls
MOODLE_SMTP_USER=identifiant-fourni
MOODLE_SMTP_PASSWORD=cle-fournie
MOODLE_NOREPLY_ADDRESS=noreply@ecousp.cd
```

Pour que les e-mails n'arrivent pas dans les indésirables, le responsable du nom de domaine ajoute les enregistrements DNS que donne le fournisseur : SPF, DKIM et DMARC. L'adresse d'expédition doit aussi être validée chez le fournisseur.

## Appliquer et tester

Après avoir modifié `.env`, dans PowerShell, depuis `D:\vide\e-cousp` :

```powershell
docker compose up -d
docker compose exec --user www-data php php local/ecousp/cli/test_email.php --to=votre.adresse@exemple.org
```

Le script affiche le serveur utilisé puis `OK` ou l'erreur. En cas d'échec, relancer avec `--verbose` pour voir la réponse du serveur. Erreurs courantes :

| Message | Cause probable |
| --- | --- |
| `Could not authenticate` | Identifiant ou mot de passe faux ; pour Gmail, utiliser le mot de passe d'application, pas le mot de passe du compte |
| `Failed to connect to server` | Mauvais serveur ou port, ou port 587 bloqué par le pare-feu ou le fournisseur d'accès |
| `Sender address rejected` | `MOODLE_NOREPLY_ADDRESS` n'est pas une adresse autorisée chez le fournisseur |

Pour revenir à Mailpit, vider `MOODLE_SMTP_HOST` dans `.env` puis relancer `docker compose up -d`.

Le mot de passe SMTP reste dans `.env`, qui n'est jamais envoyé sur GitHub.
