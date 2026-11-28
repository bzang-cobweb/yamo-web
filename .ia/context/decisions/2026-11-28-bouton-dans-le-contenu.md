# `2026-11-28` — Le bouton d'envoi d'un formulaire peut être placé dans le contenu (`submit.inline`)

- **Type** : décision
- **Question posée** : demande de l'humain dans le chat, le 2026-11-28 : « déplacer le submit button dans la zone de
  contenu » (panneau de connexion), et le faire « au niveau de la resource ».
- **Ce qui est retenu** :
  - paquet form : `Form::submitInline(): bool` (défaut `false`) ; `FormResource` sert alors `submit.inline: true` ;
  - app : `DynamicForm` rend le bouton sous les champs quand `submit.inline` est vrai, même dans un écran à barre
    fixe (`FixedFooterLayout`) ; la barre reste utilisée pour faire défiler vers une étape ou une erreur ;
  - les formulaires du panneau de connexion le servent : `auth.login`, `auth.session.password`,
    `auth.session.new-password`, `auth.register`. `auth.code` n'a pas de bouton (`submit.hidden`).
- **Motif** : la demande ; le contenu du panneau est centré verticalement (décision 2026-11-28-app-connexion-centree),
  le bouton suit le formulaire au lieu de rester collé en bas.
- **Portée** : `packages/form` (Form, FormResource), `Modules/Auth/app/Forms` (les quatre formulaires), app
  (`features/form/components/DynamicForm.tsx`, type `FormSubmit.inline`).
- **Corollaires** : pendant le chargement d'une définition, `FormLoader` pose encore un bouton d'attente dans la barre
  fixe (il ne connaît pas `inline` avant la définition) ; il disparaît dès que le formulaire s'affiche.
- **Tranché par** : l'humain (demande dans le chat) ; le nom `inline` et les quatre formulaires, par la session.
