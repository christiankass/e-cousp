# Design System — e‑COUSP RDC

Ce document fixe les règles visuelles de la plateforme. Toute nouvelle page (certificats, paiements, tableaux de bord) les suit. Les valeurs sont les jetons Tailwind CSS de [`tailwind.config.js`](../tailwind.config.js) ; les composants sont dans `moodle-plugins/theme/ecousp/tailwind/`. L'aperçu visuel est dans [`design-preview.html`](design-preview.html).

## Product Context
- **Quoi** : plateforme de formation en ligne (Moodle 4.5) du Centre des opérations d'urgence de santé publique de la RDC, rattaché à l'INSP.
- **Pour qui** : agents de santé et équipes de riposte en RDC (26 provinces), formateurs, coordonnateurs provinciaux, partenaires et apprenants internationaux. Beaucoup se connectent depuis un téléphone, sur un réseau lent.
- **Espace** : formation professionnelle en santé publique ; références de ton : Coursera, OpenWHO.
- **Type** : web app (catalogue public, espace apprenant et formateur, tableaux de bord).
- **Memorable thing** : « Une plateforme officielle et sérieuse, aussi simple qu'un site grand public. »

## Aesthetic Direction
- **Direction** : institutionnel clair (maquette A choisie le 9 novembre 2026).
- **Décoration** : mesurée. Depuis décembre 2026, des dégradés bleus et des halos doux (bleu, cyan, jaune du drapeau) colorent les fonds : connexion, accueil, bandeau certificat, en-têtes de « Mon espace » et des fiches. Jamais de liseré coloré ni d'illustration décorative ; les photos de formation et le logo INSP portent l'identité.
- **Mood** : calme, lisible, digne de confiance. On doit sentir l'institution sans l'austérité d'une administration.
- **Signes distinctifs** : un seul bleu, beaucoup de blanc, grande photo sur l'accueil, chiffres clés, logos partenaires.

## Typography
- **Display, body et data** : Inter, une seule famille. Choix de l'utilisateur, conservé : elle est servie par le thème (48 Ko), ce qui évite un appel à Google Fonts lent ou bloqué en RDC, et ses chiffres tabulaires (`font-variant-numeric: tabular-nums`) servent les tableaux de bord.
- **Code** : police monospace du système (rare sur la plateforme).
- **Graisses** : 400 texte, 600 boutons et libellés, 700 titres.
- **Loading** : auto-hébergée dans `theme_ecousp/fonts` (licence OFL), repli `system-ui`.
- **Scale (rem)** : 0.75 (mentions) / 0.8125 (méta) / 0.875 (secondaire) / 1 (texte) / 1.0625 (intro) / 1.375 / 1.75 / 2 / 2.5 (titre d'accueil).
- **Langues** : chaque texte existe en français et en anglais ; prévoir 20 % de longueur en plus pour l'anglais ou le français selon le cas.

## Color
- **Approche** : restreinte. Le bleu est la seule couleur d'action ; les autres couleurs ne servent qu'aux états.
- **Primary** : `#0A58CA` — liens, boutons principaux, menu actif. Survol `#08468F`.
- **Tint** : `#EEF4FF` — fonds de mise en avant (panneau d'inscription, badges).
- **Neutrals** : `#FFFFFF` → `#F9FAFB` (fond doux) → `#EAECF0` (traits) → `#D0D5DD` (bords de champs) → `#475467` (texte discret) → `#344054` (texte) → `#101828` (titres).
- **Dégradés (fonds uniquement)** : `$ecousp-gradient` = `#1A6FE8` → `#0A58CA` → marine `#0B2A5B` ; cyan santé `#12A4C0` et jaune `#F2C200` seulement en halos transparents. Le texte et les boutons gardent le bleu unique.
- **Semantic** : succès `#067647`, alerte `#B54708` sur `#FFFAEB`, erreur `#B42318`, info = primary. Le jaune `#F2C200` (drapeau RDC) reste un accent ponctuel, jamais pour du texte.
- **Contraste** : tout texte atteint WCAG AA (4,5:1) sur son fond.
- **Dark mode** : non prévu ; Moodle 4.5 ne le gère pas nativement.

## Spacing
- **Base** : 4 px (rem Bootstrap).
- **Densité** : confortable sur les pages publiques, compacte dans les tableaux de bord.
- **Scale** : 2xs(2) xs(4) sm(8) md(16) lg(24) xl(32) 2xl(48) 3xl(64).

## Layout
- **Approche** : grid-disciplined.
- **Grid** : 1 colonne sur téléphone, 2 sur tablette, 3 à 4 cartes de formation sur ordinateur.
- **Max content width** : 1240 px ; textes longs limités à 40 rem.
- **Border radius** : sm 8 px (champs, boutons), md 16 px (cartes), lg 24 px (panneaux), full 9999 px (badges, recherche).
- **Ombres** : très légères, uniquement au survol des cartes.

## Motion
- **Approche** : expressive mais légère (décembre 2026, demande du COUSP). CSS seulement, `transform` et `opacity`, aucune bibliothèque.
- **Entrées** : la carte de connexion arrive avec un léger « pop » ; le titre, le texte et les boutons de l'accueil montent en cascade ; sections et cartes de formation apparaissent au défilement (petit script du pied de page, IntersectionObserver, une seule fois).
- **Survol** : boutons principaux qui se soulèvent avec une ombre bleue, pression à 98 % au clic ; images des cartes qui montent et zooment légèrement.
- **En continu** : seulement deux halos très lents derrière les panneaux bleus (14 à 18 s) et le dégradé du bandeau certificat (16 s).
- **Easing** : `cubic-bezier(.16, 1, .3, 1)` pour les entrées et survols.
- **Duration** : 200 ms pour les survols, 600 à 1000 ms pour les entrées.
- `prefers-reduced-motion` coupe toutes les animations et transitions ; sans JavaScript, rien n'est masqué.

## Implémentation : Tailwind CSS
- **Outil** : Tailwind CSS 3, utilitaires préfixés `tw-` (`tw-text-primary`, `tw-rounded-md`, `md:tw-grid-cols-2`). Pas de Bootstrap ni de Materialize pour les écrans e-COUSP ; Bootstrap reste seulement sous les pages internes de Moodle.
- **Jetons** (`tailwind.config.js`) : palette fermée (`primary`, `primary-dark`, `tint`, `navy`, `cyan`, `flag`, `ink`, `body`, `muted`, `subtle`, `field`, `line`, `mist`, `soft`, `success`, `warning`, `danger`), échelle typographique (`xs` à `3xl`), rayons (`sm` 8 px, défaut 10 px, `md` 16 px, `lg` 24 px), ombres (`xs`, `card`, `blue`), dégradé `bg-ecousp-gradient`, easing `ease-out`, animations `rise`, `pop`, `drift`, `flow`, `float`. Une couleur absente de la palette n'existe pas en utilitaire : c'est voulu.
- **Points de rupture** : ceux de Bootstrap 4, pour basculer en même temps que Moodle : `sm` 576, `md` 768, `lg` 992, `xl` 1200 px.
- **Composants** : une classe `ecousp-*` par composant réutilisable (carte de formation, badge, panneau, bouton, barre du haut...), écrite avec `@apply` dans un fichier par composant ou par page. Les gabarits Mustache utilisent ces classes, et des utilitaires `tw-` pour la mise en page ponctuelle.
- **Compilation** : `npm run build:css` produit `theme/ecousp/style/ecousp.css`, versionnée et vérifiée par le CI.

## Règles pour les nouvelles pages
- Partir des jetons de `tailwind.config.js` (utilitaires `tw-` ou `@apply`), jamais d'une couleur en dur.
- Un seul bouton principal (bleu plein) par écran ; les autres sont secondaires (contour) ou en lien.
- Tester chaque écran à 360 px de large.
- Pas de dégradé violet, pas de grille de 3 icônes dans des ronds colorés, pas de photo de banque d'images générique.
- Pas de fausse interface dessinée en blocs (lecteur vidéo, tableau de bord) : une vraie photo ou rien.
- Pas d'étiquette posée sur les photos ; l'information va sous l'image.
- Un seul libellé par intention : « Explorer les formations » pour le catalogue, « Créer un compte gratuit » pour l'inscription.

## Decisions Log
| Date | Décision | Rationale |
|------|----------|-----------|
| 2026-11-09 | Style « institutionnel clair » (maquette A) | Le premier design façon Udemy ne convenait pas ; l'utilisateur a choisi la maquette A. |
| 2026-11-09 | Inter auto-hébergée | Lisible, chiffres tabulaires, et pas de dépendance à Google Fonts depuis la RDC. |
| 2026-11-10 | Passe design-taste-frontend | Vraie photo dans l'accueil, sous-titre de 20 mots, étapes sans cartes numérotées, « Nouveau » sorti des photos, plus de violet. |
| 2026-11-10 | Création de ce document | Skill /design — formaliser le système existant avant certificats et paiements. |
| 2026-11-23 | Certificats et page de vérification | PDF blanc, Inter, liseré bleu et jaune du drapeau comme seule décoration ; page de vérification en résultat + formulaire, un seul bouton principal. |
| 2026-12-24 | Couleur et mouvement | L'utilisateur voulait une application plus vivante : page de connexion en deux panneaux (dégradé bleu + formulaire), dégradés et halos en fond, animations d'entrée, de survol et au défilement, toujours sans bordure colorée ni contour au clic. |
| 2026-12-25 | Passage à Tailwind CSS | Demande du COUSP : Tailwind exclusivement pour le style, composants réutilisables, architecture CSS propre, sans Bootstrap ni Materialize. Rendu inchangé (comparé capture par capture) ; tableaux de bord ramenés à la palette (dégradé e-COUSP, plus de couleurs hors palette). |
