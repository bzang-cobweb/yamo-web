# `2026-11-28` — App : le panneau de connexion titré par étape, retour dans l'en-tête, l'accueil après connexion

Remplacée en partie par : 2026-11-28-actions-sous-formulaire.md

- **Type** : décision
- **Remplace en partie** : 2026-11-28-app-connexion-panneau (titre fixe `auth.signInOrUp`, lien « Étape
  précédente », lien « Essayer autrement », fermeture sans navigation)
- **Question posée** : contrat `specs/2026-11-28-panneau-et-profil.md`, découpage « App », panneau.
- **Ce qui est retenu** :
  - `BottomSheet` : `title` facultatif (vide : l'en-tête ne garde que la croix) et `onBack` facultatif (flèche à gauche,
    style de `BackHeader`, `<testID>-back`) ; le titre est identifié `<testID>-heading` ;
  - `AuthFlow` reçoit un `frame(header, body)` : chaque étape donne son en-tête au panneau d'`AuthSheet` — vide pour le
    formulaire de connexion, « Bon retour », le chargement et le code ; mot de passe : `auth.panel.signIn` en mode
    `sign-in` ou `create` (dont « Mot de passe oublié ? »), `auth.panel.signUp` en mode `register` ; inscription :
    `auth.panel.signUp` ;
  - à l'étape du code, la flèche de l'en-tête remplace « Étape précédente » ; « Essayer autrement » devient un bouton
    secondaire (bordé de la couleur principale) sous le champ code, à la place du bouton d'envoi ;
  - « Bon retour » : titre, identifiant, note et erreur centrés ;
  - après la connexion (`finish` : mot de passe ou inscription), `router.dismissTo('/')` (l'onglet Accueil,
    `app/(tabs)/index.tsx`), comme `dismissTo('/profile')` du profil.
- **Décidé seul (mode nuit)** :
  - le compte à récupérer (`restore`) : panneau « Se connecter » ; sa récupération ne navigue pas (hors `finish`) ;
  - `dismissTo` plutôt que `replace` : depuis un écran empilé (fiche), on revient aux onglets sans doubler la pile ;
  - un « render prop » plutôt qu'un état remonté : le panneau reste le même élément d'une étape à l'autre (pas de
    remontage du `Modal`).
- **Portée** : app (`features/auth`, `shared/components/BottomSheet.tsx`).
- **Tranché par** : session de nuit
