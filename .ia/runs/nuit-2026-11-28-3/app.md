# Nuit 2026-11-28 (troisième) — tâche app (point 9 du contrat `specs/2026-11-28-profil-pages.md`)

## STATUT

Fait. `npx tsc --noEmit` sans erreur ; Jest : `Test Suites: 76 passed, 76 total`, `Tests: 505 passed, 505 total`.
`npx expo lint` : 7 problèmes, tous préexistants (Slider, FilterScreen, WishlistScreen, profileFormLink.test), aucun
dans les fichiers touchés.

## Commits

- mobile `957caa0` (branche `nuit/2026-11-28-3`) — Page « Code de confirmation » pour tout code du profil, à la place
  du panneau.
- web : la décision `.ia/context/decisions/2026-11-28-app-page-du-code.md`, la ligne `Remplacée par :` en tête de
  `2026-11-28-app-liste-code.md`, ce rapport.

## Fait

- Route `src/app/profile/code.tsx` → `features/auth/screens/CodeScreen.tsx` : en-tête `auth.confirmationCode`, croix à
  droite (`router.back()`), pas de flèche ; formulaire `auth.code` `params={{ challenge }}` (sans bouton, servi
  `submit.hidden`) et `ResendCodeLink` ; `pending` → défi suivant dans la même page.
- Registre `features/auth/utils/code-page.ts` : `verifyByCode(challenge, { applyUser })` → `Promise<résultat | null>`.
- `ChallengeFlow` : le formulaire, puis `verifyByCode` ; utilisé par `ProfileForm` comme avant.
- `useItemActions` et le menu du haut de `ProfileListScreen` : `verifyByCode` (message + rechargement inchangés).
- `BackHeader` : prop `onClose` (croix seule) ; `ProfileScreenShell` : prop `onClose`.
- `CodeSheet.tsx` supprimé (`git rm`), son hôte retiré de `_layout.tsx` ; `profile/code` déclaré dans la pile protégée.
- `auth.confirmationCode` ajouté à `shared/i18n/test-messages.ts`.

## Tests

- `CodeScreen.test.tsx` (remplace `ChallengeFlow.test.tsx`, vrai formulaire du code, définition simulée
  `submit.hidden`) : titre, croix, pas de flèche, **pas de bouton**, défi passé au formulaire, renvoi ; 6 chiffres →
  vérification, retour, compte repris, résultat rendu ; `applyUser: false` ; `pending` → même page, champ vide ; code
  refusé → la page reste ; **croix → retour sans valider** (`null`) ; ouverte sans défi → retour.
- `ProfileFormScreen.test.tsx` : **formulaire → page du code** → retour puis suite (retour au profil, message, compte) ;
  croix → retour au formulaire, rien de validé ; suppression du compte par code inchangée.
- `ProfileListScreen.test.tsx` : **action de carte → page du code → retour, message, rechargement** ; croix → pas de
  message, rechargement ; menu du haut → page, message, rechargement.
- `BackHeader.test.tsx` : `onClose` → croix seule.

## Écarts

- Aucun sur le périmètre. L'envoi du formulaire reste « en cours » pendant que la page du code est ouverte (il attend
  le résultat) — sans effet visible, la page le recouvre.

## Décisions

- `2026-11-28-app-page-du-code` (remplace `2026-11-28-app-liste-code`).

## Non vérifié

- Pas d'essai dans le simulateur (consigne) : animation de la page, double `router.back()` (page puis formulaire en
  suite `back`), geste de retour iOS et bouton retour Android (couverts par le démontage, non rejoués).
- Le texte réel de `auth.confirmationCode` vient du serveur (`mobile.php`, tâche serveur).
- Un formulaire en panneau (`ProfileFormSheet`) qui demanderait un code : la page s'ouvrirait sous le panneau (aucun
  cas aujourd'hui, noté en risque dans la décision).

## Suites

- Qa-check d'intégration : ouvrir « Changer de numéro » et « Vérifier » un numéro sur l'API locale, vérifier la page,
  la croix et le retour.
