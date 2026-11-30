# `2026-11-30` — « Essayez autrement » sous le code de connexion

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « dans le formulaire de code, ajouter try another way »,
  puis, après une première version à choix (autre canal, autre identifiant) : « faire simple, le lien try another way
  redirige simplement vers la page se connecter ou s'inscrire ».
- **Ce qui est retenu** : sous le code de connexion et d'inscription, après « Vous ne l'avez pas reçu ? Envoyer un
  nouveau code », un bouton secondaire (demandé ensuite : « afficher ce lien en bouton ») « Essayez autrement » (texte existant `auth::mobile.auth.tryAnotherWay`) ramène au formulaire
  « Se connecter ou s'inscrire » (`FormAction::form('auth.login')`). Ce qui avait été saisi est gardé ; depuis
  « Bon retour », le formulaire est vide. Pas de lien sur les codes du profil. Pas de nouvelle route.
- **Motif** : la demande, au plus simple.
- **Portée** : web (`Modules/Auth/app/Forms/CodeForm.php`, `packages/form/src/Support/FormAction.php`,
  `Modules/Auth/lang/*/mobile.php`) ; app (`AuthFlow.tsx`, `CodeForm.tsx`, `FormActions.tsx`, `features/form/types`).
- **Corollaires** : le panneau de choix des actions sous un formulaire (`FormAction::choices`, son panneau dans
  `FormActions.tsx`, le type `choices`), qu'aucun formulaire n'utilisait, est retiré, ainsi que les textes inutilisés
  « Recevoir un code par SMS / par e-mail » (`codeBySms`, `codeByEmail`). Une action ouvre une route, un formulaire ou
  une page web.
- **Tranché par** : l'humain (demande dans le chat)
