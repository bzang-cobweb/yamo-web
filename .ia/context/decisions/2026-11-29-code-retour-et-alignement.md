# `2026-11-29` — Le code ouvert par un formulaire a une flèche de retour ; dans le profil, il est aligné à gauche

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « changer email, le formulaire code de confirmation n'a
  pas le bouton retour et aligner son titre, sous-titre, note à gauche ».
- **Ce qui est retenu** :
  - **App, code ouvert par un formulaire** (page suivante de la modale) : la flèche revient au formulaire, et la croix
    ferme toute la modale (`BackHeader` `onCloseAll`).
  - **App, code seul dans sa modale** (une carte, le menu du haut) : la croix seule, comme avant.
  - **App, autres formulaires** : une page de formulaire qui suit une autre dans la modale a aussi la flèche et la
    croix.
  - **App, ouverture du code** : un formulaire de la modale ouvre le code dans la pile de sa modale
    (`useModal().push('code')`, passé à `verifyByCode`). `router.push('/profile/code')` l'ouvrait dans une nouvelle
    modale : le code s'y croyait seul, sans flèche, et sa croix ne fermait que lui.
  - **App, flèche du code** : la demande de code dit qu'elle suit un formulaire (`afterForm`, posé par `ChallengeFlow`).
    La place de la page dans la pile ne peut pas servir : `navigation.getState()` d'expo-router renvoie un état figé,
    qui montre toujours `["[form]"]`, même une fois le code ouvert. Vu dans le simulateur le 2026-11-29 : la flèche
    revient au formulaire, avec sa saisie.
  - **App, liens sous le formulaire** (« Vous ne l'avez pas reçu ? Envoyer un nouveau code ») : ils suivent l'alignement
    servi du formulaire, au centre ou à gauche (`FormActions` `align`).
  - **Serveur** : `CodeForm::titleAlign` sert `start` (à gauche) pour tout code du profil, et `center` à la connexion
    et à l'inscription. Le panneau de connexion reste centré (décision 2026-11-28-formulaire-sans-bouton).
- **Motif** : la demande. Une page suivante d'une modale revient en arrière, et la modale du profil aligne à gauche
  (décision 2026-11-29-titre-de-modale-a-gauche).
- **Portée** :
  - app : `shared/components/BackHeader.tsx`, `shared/navigation/modal.ts`, `features/auth/screens/CodeScreen.tsx`,
    `ProfileFormScreen.tsx`, `components/ChallengeFlow.tsx`, `utils/code-page.ts`, `features/form/components/FormActions.tsx` ;
  - serveur : `Modules/Auth/app/Forms/CodeForm.php`.
- **Corollaires** : aucun autre.
- **Tranché par** : l'humain (demande dans le chat)
