# `2026-11-28` — Les actions sous un formulaire (`Form::afterSubmit`, `after_submit`)

- **Type** : décision
- **Remplace en partie** : 2026-11-28-app-formulaire-du-code (« Envoyer un nouveau code » n'est plus écrit dans
  l'app : il est servi avec le formulaire du code) ; 2026-11-28-app-code-connexion (« Essayez autrement » retiré) ;
  2026-11-28-app-panneau-titres (les titres du panneau de connexion sont servis, plus codés dans l'app ; « Mot de passe
  oublié ? » est servi).
- **Question posée** : l'humain, dans le chat, le 2026-11-28 : servir depuis le serveur ce qui suit un formulaire, de
  façon générique, pour ajouter des liens et des boutons sous n'importe quel formulaire depuis sa ressource, sans
  toucher l'app ; contrat validé dans le chat (deux tours).
- **Ce qui est retenu** :
  - vocabulaire, paquet form : `Form::afterSubmit()` (défaut `[]`), servi par `FormResource` sous `after_submit`
    (toujours présente) ; `Bza\Form\Support\FormAction` : `link` (lien texte) ou `button` (bouton secondaire), `key`
    (identifiant de test `form-action-<key>`), `prefix` (texte avant le lien), `submission` + `body` (la route appelée
    et son corps), `choices` (un petit panneau de choix titré du libellé), `form` + `params` (un formulaire ouvert à la
    place du contenu courant : `GET forms/{name}` avec `params` en query string ; `params` sérialisé en objet, `{}` si
    vide) ;
  - suites d'un envoi réussi (`SuccessAction`) : `stay` (le message, on reste), `reload` (le message, puis le même
    formulaire rechargé, même nom et mêmes paramètres, pour montrer les données à jour), `back`, `profile`,
    `sign-out` ; une réponse défi (`{challenge, channel, destination}`) mène d'abord à la page du code, la suite servie
    vient une fois le code validé (rien si la page est fermée avant) ;
  - Auth : le trait `Forms/Concerns/ReadsChallenge` lit `?challenge=` (chaîne non vide ≤ 128, défi d'un compte connecté
    réservé à ce compte) : le code encore attendu (`pendingCode()`) ou le défi quel que soit son état (`challenge()`) ;
    `auth.code` ne sert plus que « Vous ne l'avez pas reçu ? Envoyer un nouveau code » (`resend`, `POST
    /v1/auth/codes/resend`, `{challenge}`, `stay`) ; `auth.session.password` sert « Mot de passe oublié ? »
    (`forgot-password`, `form` `auth.session.new-password` avec `{challenge, reset: 1}`, rien sans défi lisible) ;
    `auth.session.new-password` porte le champ caché `reset` (`?reset=`), que l'app renvoie avec les valeurs à
    `POST /auth/session` (le service ne valide plus que `password` et `password_confirmation` par les règles du
    formulaire ; `reset` reste lu par `SessionRequest`, booléen) ;
  - titres du panneau de connexion = `navigation_title` servi : `auth.login` aucun, `auth.code` « Code de confirmation »
    quand un code est attendu, `auth.session.password` « Se connecter », `auth.session.new-password` « S'inscrire »
    pour un défi d'inscription sinon « Se connecter », `auth.register` « S'inscrire » ; l'étape « récupérer le compte »
    garde son titre de l'app ;
  - app : une seule logique « après succès », `features/auth/utils/after-success.ts` (`afterSuccess`,
    `submitAndFollow`, `useSuccessHandlers`, `SuccessHandlersContext`), utilisée par le bouton d'envoi des formulaires
    du profil (`ProfileForm`), les actions sous un formulaire (`FormActions`) et les actions d'une liste
    (`useItemActions`, où `back` et `profile` ne donnent que le message) ; `back`, `profile` et `sign-out` viennent de
    l'écran par le contexte (défaut : retour avec le message, retour au profil, message puis déconnexion) ; `reload`
    vient de `FormLoader` (définition redemandée puis formulaire remonté) ou de `ProfileForm` ;
  - app, cible `form` : `DynamicForm` / `FormLoader` remontent `onOpenForm({name, params})` ; par défaut, la page
    `/profile/[form]` avec ses paramètres (la route transmet ses autres paramètres au formulaire) ; dans le panneau de
    connexion, le formulaire ouvert remplace celui de l'étape du mot de passe (même envoi à `auth/session`, même
    suite), la flèche revient au formulaire d'avant ; `FormLoader` remonte la définition chargée (`onDefinition`) pour
    le titre du panneau ;
  - un champ caché servi en booléen garde son booléen dans les valeurs (`reset: true`, pas `"true"`).
- **Écarté** : « Essayez autrement » (mis de côté : le serveur ne révèle pas l'autre identifiant d'un compte, et l'app
  devait le deviner par la mémoire de l'appareil) ; la cible `step` (plus de cas) ; une cible `next` (pas de cas pour
  l'instant).
- **Motif** : la demande ; ce qui suit un formulaire est décidé par le serveur, comme ses champs et ses liens.
- **Portée** : `packages/form` (SuccessAction, FormAction, Form, FormResource, ListingResource phpdoc) ;
  `Modules/Auth` (ReadsChallenge, CodeForm, SessionPasswordForm, SessionNewPasswordForm, RegisterForm, SessionService) ;
  app (`features/form`, `features/auth/utils/after-success.ts`, `AuthFlow.tsx`, `CodeForm.tsx`, `ChallengeFlow.tsx`,
  `ProfileFormScreen.tsx`, `SessionService.ts`, `ProfileFormService.ts`, `features/list/hooks/useItemActions.ts`,
  `app/profile/[form].tsx`).
- **Corollaires** : les identifiants de test `auth-code-resend`, `code-resend`, `auth-forgot-password`,
  `auth-other-way*` disparaissent au profit de `form-action-*` ; `TryAnotherWay.tsx`, `ResendCodeLink.tsx`,
  `utils/resend-code.ts` sont supprimés ; `sessionService.open` ne prend plus `reset`. Une nouvelle valeur de
  `SuccessAction` ou une nouvelle cible d'action demande une nouvelle version de l'app. `openapi.json` n'est pas
  régénéré ici.
- **Tranché par** : l'humain (validé dans le chat)
