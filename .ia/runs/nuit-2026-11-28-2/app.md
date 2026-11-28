# Nuit 2026-11-28 (deuxième) — tâche app

**STATUT** : fait. `npx tsc --noEmit` propre ; Jest : **Test Suites: 76 passed, 76 total — Tests: 500 passed, 500 total**.

Contrat : `specs/2026-11-28-panneau-et-profil.md` (partie « App »). Dépôt mobile, branche `nuit/2026-11-28-2`, rien
poussé. API simulée dans les tests (l'état du serveur n'est pas utilisé).

## Commits mobile

- `76fbc45` Formulaire : `submit.hidden` ne rend aucun bouton d'envoi
- `08aaea1` Code du profil : formulaire générique `auth.code?challenge=`, lien partagé `ResendCodeLink`
- `d22d4c4` Panneau de connexion : titre par étape, flèche de retour, « Essayer autrement » en bouton, « Bon retour »
  centré, l'accueil après la connexion
- `cdcb4d7` Menu du profil : la ligne grise `description`
- `241a2bc` Panneau : titre de l'en-tête identifié `<testID>-heading` ; test du profil sans note locale
- `814d6ed` Listes : une action qui répond par un défi ouvre le panneau du code, puis message et rechargement

## Par point

1. **`submit.hidden`** — `FormSubmit.hidden?: boolean` ; `DynamicForm` ne place rien dans la barre fixe ni sous les
   champs (une étape intermédiaire garde « Suivant »). Tests : `CodeAutoSubmit.test.tsx` (sans barre, avec barre, étapes).
2. **Code générique** — `AuthCodeStep` et `CodeStep` (`ChallengeFlow`) chargent `auth.code` avec
   `params={{ challenge: challenge.challenge }}` ; notes locales retirées (connexion et profil) ; `ResendCodeLink`
   (`auth.didntGetIt` / `auth.sendNewCode`, `utils/resend-code.ts`) aux deux endroits. Tests : `AuthSheet.test.tsx`
   (demande `{ challenge: 'c-email' }`, titre/sous-titre servis, pas de bouton), `ChallengeFlow.test.tsx`.
3. **Panneau** — `BottomSheet` : `title` facultatif, `onBack` (flèche à gauche) ; `AuthFlow` reçoit `frame(header, body)` :
   vide (connexion, « Bon retour », code), `auth.panel.signIn` (mot de passe `sign-in`/`create`, récupération),
   `auth.panel.signUp` (mot de passe `register`, inscription) ; flèche de l'en-tête au code (lien « Étape précédente »
   retiré) ; « Essayer autrement » bouton secondaire sous le champ ; « Bon retour » centré ; `finish` →
   `router.dismissTo('/')`. Tests : `AuthSheet.test.tsx`, `BottomSheet.test.tsx`.
4. **Menu** — `ProfileMenuItem.description?: string | null`, ligne `type="small"` `themeColor="textSecondary"` sous le
   libellé (`profile-link-<key>-description`). Tests : `ProfileScreen.test.tsx` (couleur vérifiée),
   `ProfileSubMenuScreen.test.tsx`.
5. **Listes** — `CodeSheet.tsx` : `verifyByCode(challenge): Promise<boolean>` + `CodeSheetHost` (posé dans
   `app/_layout.tsx`), panneau à la taille du contenu avec `CodeStep`. `useItemActions` et `pressHeaderAction` attendent
   le code si `profileFormService.submit` rend `kind: 'challenge'` ; validé : `success.message`, liste rechargée.
   Tests : `ProfileListScreen.test.tsx` (carte, carte fermée sans code, menu du haut).
6. **Textes de test** — `auth.panel.signIn` « Se connecter », `auth.panel.signUp` « S'inscrire ».

## Écarts au contrat

- Aucun sur l'API. `FormLoader` montre encore, le temps du chargement de `auth.code`, le bouton d'attente dans la barre
  fixe (il ne connaît pas `hidden` avant la définition) ; il disparaît au premier rendu.
- Le commit `08aaea1` laisse `ProfileFormScreen.test.tsx` rouge (testID `code-sent` retiré) jusqu'à `241a2bc`.

## Décisions (web, `.ia/context/decisions/`)

`2026-11-28-app-formulaire-sans-bouton`, `2026-11-28-app-code-generique`, `2026-11-28-app-panneau-titres`,
`2026-11-28-app-menu-ligne-grise`, `2026-11-28-app-liste-code`. Points tranchés seul : « Suivant » gardé aux étapes
intermédiaires ; note locale du profil retirée aussi ; récupération de compte titrée « Se connecter », sans navigation ;
`dismissTo('/')` plutôt que `replace` ; panneau global pour le code des listes ; panneau fermé → pas de message mais
rechargement ; résultat `user` → `setUser`.

## Non vérifié

- Rien n'a été vu sur simulateur ni appareil (interdit cette nuit) : rendu de la flèche et du titre vide de l'en-tête,
  bouton secondaire, `router.dismissTo('/')` depuis un onglet autre que l'accueil ou depuis la fiche, `Modal` du
  panneau du code par-dessus un écran empilé.
- Intégration avec le vrai serveur (sous-titres de `auth.code?challenge=`, `submit.hidden`, `description`, routes
  `me/phones/{id}/verify|deletion`) : seulement simulée.
