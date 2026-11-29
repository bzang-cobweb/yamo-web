# `2026-11-28` — App : tout code du profil s'affiche dans une page « Code de confirmation »

Remplacée en partie par : 2026-11-29-app-formulaire-en-modale.md

Remplace : 2026-11-28-app-liste-code.md (le panneau du code ; le reste — défi détecté, message de l'action, rechargement — est repris)

- **Type** : décision
- **Question posée** : contrat `specs/2026-11-28-profil-pages.md`, point 9 (demande « Envoi code » de
  `specs/todo/2026-11-28-yamo-profil-pages.md`).
- **Ce qui est retenu** :
  - une seule page de code pour le profil, la route `/profile/code` (`src/app/profile/code.tsx` →
    `features/auth/screens/CodeScreen.tsx`) : en-tête titré `t('auth.confirmationCode')`, une croix à droite qui ferme
    la page (`router.back()`), pas de flèche à gauche ; contenu : formulaire `auth.code` avec `params={{ challenge }}`
    (servi `submit.hidden`, envoyé au sixième chiffre) et `ResendCodeLink` ;
  - un petit registre en module (`features/auth/utils/code-page.ts`) : `verifyByCode(challenge, { applyUser })` pose le
    défi, pousse la route et rend une promesse : le dernier résultat validé, ou `null` si la page est quittée avant ;
  - formulaire du profil (`ChallengeFlow`, utilisé par `ProfileForm`) : envoi → défi → `verifyByCode` ; code juste →
    la page revient à l'écran d'avant, puis la suite du formulaire (`success` : retour au profil ou à la liste, message,
    ou déconnexion) ; un défi suivant (`pending`) est demandé dans la même page ;
  - action de liste (`useItemActions`) et menu du haut (`ProfileListScreen`) : `verifyByCode` ; code juste → retour à
    la liste, message `success.message` de l'action, liste rechargée ;
  - `BackHeader` reçoit `onClose` : ni flèche ni `right`, la seule croix ; `ProfileScreenShell` le transmet ;
  - `CodeSheet`/`CodeSheetHost` retirés (et leur hôte dans `_layout.tsx`) ; la connexion (panneau `AuthSheet`) ne
    change pas.
- **Décidé seul (mode nuit)** :
  - la route plutôt que remplacer le contenu de l'écran du formulaire : un seul composant pour le formulaire et les
    listes, et une vraie page (geste et bouton retour Android ferment comme la croix) ;
  - quitter la page par tout moyen (croix, geste, retour Android) = démontage = `null` : rien n'est validé, le
    formulaire garde ses valeurs ; liste : pas de message, rechargement quand même (comme avant) ;
  - `applyUser` : par défaut la page reprend le compte renvoyé (`setUser`, un numéro vérifié) ; le formulaire du
    profil passe `false` et s'en charge (un compte supprimé n'est pas remis dans l'app) ;
  - la page ouverte sans défi (lien direct, app relancée) revient aussitôt ;
  - le code juste : `router.back()` d'abord, puis la promesse résolue : l'appelant fait sa suite une fois la page
    retirée (un formulaire en `back` fait donc deux retours, la page puis le formulaire) ;
  - l'envoi du formulaire reste « en cours » tant que la page du code est ouverte (il attend `verifyByCode`).
- **Risque assumé** : un formulaire du profil ouvert dans un panneau (`ProfileFormSheet`, un `Modal` : réservations)
  qui demanderait un code ouvrirait la page sous le panneau ; aucun ne le fait aujourd'hui. Le démontage en mode
  StrictMode de développement (double effet) fermerait la demande : l'app n'utilise pas StrictMode.
- **Portée** : app (`features/auth`, `features/list`, `shared/components/BackHeader`, `src/app`).
- **Tranché par** : session de nuit
