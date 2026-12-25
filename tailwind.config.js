// Tailwind CSS: design system e-COUSP (docs/DESIGN.md).
//
// Une seule feuille est produite, moodle-plugins/theme/ecousp/style/ecousp.css,
// chargée par le thème après Boost (config.php, $THEME->sheets). Elle est versionnée :
// le serveur n'a pas besoin de Node. Après une modification des sources
// (moodle-plugins/theme/ecousp/tailwind/) ou des gabarits : npm run build:css.
//
// Choix pour cohabiter avec Moodle :
// - Tailwind 3 : sa sortie n'est pas dans des « cascade layers » (Tailwind 4 l'est, et
//   les styles de Boost, non rangés, l'emporteraient toujours) et ses couleurs restent
//   en hexadécimal, lisibles par les anciens navigateurs Android encore courants en RDC ;
// - préfixe « tw- » : aucune collision avec les classes de Bootstrap que Moodle utilise
//   (.collapse, .container, .border, .shadow...) ;
// - preflight coupé : le « reboot » de Bootstrap reste celui des pages de Moodle.

/** @type {import('tailwindcss').Config} */
module.exports = {
  prefix: 'tw-',
  content: [
    './moodle-plugins/theme/ecousp/**/*.{mustache,php,js}',
    './moodle-plugins/local/ecousp/**/*.{mustache,php,js}',
    './moodle-plugins/payment/gateway/ecousp/**/*.{mustache,php,js}',
    '!./moodle-plugins/**/tests/**',
    '!./moodle-plugins/**/lang/**',
  ],
  corePlugins: {
    preflight: false,
  },
  theme: {
    // Points de rupture de Bootstrap 4 (Moodle 4.5) : nos écrans basculent en même
    // temps que les pages de Moodle.
    screens: {
      sm: '576px',
      md: '768px',
      lg: '992px',
      xl: '1200px',
    },
    // Palette fermée : seules les couleurs du design system existent.
    colors: {
      transparent: 'transparent',
      current: 'currentColor',
      white: '#FFFFFF',
      black: '#000000',
      primary: {
        DEFAULT: '#0A58CA', // seule couleur d'action
        dark: '#08468F', // survol
        light: '#1A6FE8', // début du dégradé
        soft: '#D1E0FF',
      },
      tint: '#EEF4FF', // fonds de mise en avant
      navy: '#0B2A5B', // fin du dégradé
      cyan: '#12A4C0', // halos seulement
      flag: { DEFAULT: '#F2C200', soft: '#FFF4CC', ink: '#6B5200' }, // jaune du drapeau : accent ponctuel ; « ink » pour le texte sur « soft »
      ink: '#101828', // titres
      body: '#344054', // texte
      muted: '#475467', // texte discret
      subtle: '#667085',
      field: '#D0D5DD', // bords de champs
      line: '#EAECF0', // traits
      mist: '#F2F4F7',
      soft: '#F9FAFB', // fond doux
      success: { DEFAULT: '#067647', soft: '#ECFDF3' },
      warning: { DEFAULT: '#B54708', soft: '#FFFAEB' },
      danger: { DEFAULT: '#B42318', soft: '#FEF3F2' },
    },
    fontFamily: {
      sans: [
        'Inter',
        'system-ui',
        '-apple-system',
        '"Segoe UI"',
        'Roboto',
        '"Helvetica Neue"',
        'Arial',
        '"Noto Sans"',
        'sans-serif',
      ],
      mono: ['SFMono-Regular', 'Menlo', 'Monaco', 'Consolas', '"Liberation Mono"', '"Courier New"', 'monospace'],
    },
    // Échelle typographique de DESIGN.md, sans interligne imposé : chaque composant
    // garde le sien (celui de Moodle par défaut).
    fontSize: {
      xs: '.75rem', // mentions
      meta: '.8125rem', // méta
      sm: '.875rem', // secondaire
      base: '1rem', // texte
      intro: '1.0625rem', // intro
      lg: '1.375rem',
      xl: '1.75rem',
      '2xl': '2rem',
      '3xl': '2.5rem', // titre d'accueil
    },
    extend: {
      // Rayons : sm 8 px (champs), DEFAULT 10 px (boutons), md 16 px (cartes),
      // lg 24 px (panneaux), full (badges, recherche).
      borderRadius: {
        sm: '.5rem',
        DEFAULT: '.625rem',
        md: '1rem',
        lg: '1.5rem',
      },
      maxWidth: {
        container: '1240px',
        prose: '40rem',
      },
      boxShadow: {
        xs: '0 1px 2px rgba(16, 24, 40, .05)',
        card: '0 12px 32px -4px rgba(16, 24, 40, .12), 0 4px 8px -2px rgba(16, 24, 40, .06)',
        blue: '0 10px 24px -8px rgba(10, 88, 202, .55)',
      },
      backgroundImage: {
        'ecousp-gradient': 'linear-gradient(135deg, #1A6FE8 0%, #0A58CA 45%, #0B2A5B 100%)',
      },
      transitionTimingFunction: {
        out: 'cubic-bezier(.16, 1, .3, 1)',
      },
      keyframes: {
        'ecousp-rise': {
          from: { opacity: '0', transform: 'translateY(18px)' },
          to: { opacity: '1', transform: 'none' },
        },
        'ecousp-pop': {
          from: { opacity: '0', transform: 'translateY(12px) scale(.97)' },
          to: { opacity: '1', transform: 'none' },
        },
        'ecousp-drift': {
          '0%, 100%': { transform: 'translate(0, 0) scale(1)' },
          '50%': { transform: 'translate(6%, -8%) scale(1.12)' },
        },
        'ecousp-flow': {
          '0%, 100%': { backgroundPosition: '0% 50%' },
          '50%': { backgroundPosition: '100% 50%' },
        },
        'ecousp-float': {
          '0%, 100%': { transform: 'translate(0, 0)' },
          '50%': { transform: 'translate(-6px, -10px)' },
        },
      },
      // Entrées : rise (titres, textes), pop (cartes, panneaux) ; en continu, très lents :
      // drift (halos), flow (bandeau certificat), float (tuile derrière la photo d'accueil).
      animation: {
        rise: 'ecousp-rise .8s cubic-bezier(.16, 1, .3, 1) both',
        pop: 'ecousp-pop .7s cubic-bezier(.16, 1, .3, 1) both',
        drift: 'ecousp-drift 14s ease-in-out infinite',
        flow: 'ecousp-flow 16s ease-in-out infinite',
        float: 'ecousp-float 9s ease-in-out infinite',
      },
    },
  },
  plugins: [],
};
