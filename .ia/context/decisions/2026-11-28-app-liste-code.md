Remplacée par : 2026-11-28-app-page-du-code.md (le panneau du code devient une page)

# `2026-11-28` — App : une action de liste qui envoie un code ouvre le panneau du code

- **Type** : décision
- **Question posée** : contrat `specs/2026-11-28-panneau-et-profil.md`, API point 7.
- **Ce qui est retenu** :
  - un panneau du code global : `verifyByCode(challenge): Promise<boolean>` et l'unique `CodeSheetHost` posé dans
    `_layout.tsx` (état du module, comme `AuthSheetHost`) ; il affiche `CodeStep` (formulaire `auth.code?challenge=`,
    renvoi partagé), à la taille de son contenu, sans titre, le bandeau des messages par-dessus ;
  - `useItemActions` (boutons de carte) et `pressHeaderAction` de `ProfileListScreen` (menu du haut) : si
    `profileFormService.submit` répond par un défi (`challenge`, `channel`, `destination`, détection existante), ils
    attendent `verifyByCode` ; code validé : le message `success.message` de l'action, puis la liste rechargée.
- **Décidé seul (mode nuit)** :
  - le panneau plutôt qu'un écran : rien à ajouter au routeur, appelable de toute liste ;
  - un code suivant (`pending`) remplace le défi dans le même panneau ; un résultat `user` met le compte à jour
    (`setUser`, un numéro principal vérifié) ;
  - panneau fermé avant le code : pas de message, la liste est rechargée quand même (rien n'a changé côté serveur) ;
  - le message affiché est celui de l'action (`submission.success.message`) : la réponse de vérification n'en porte
    pas ; menu du haut, `success.action = back` referme l'écran comme avant, après le code.
- **Portée** : app (`features/auth`, `features/list`, `_layout.tsx`).
- **Tranché par** : session de nuit
