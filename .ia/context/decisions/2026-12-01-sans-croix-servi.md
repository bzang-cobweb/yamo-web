# `2026-12-01` — Un formulaire ou une liste peut se servir sans croix

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « ajouter aussi la possibilité de retirer la croix pour
  fermer sur un panel ou une page ».
- **Ce qui est retenu** :
  - `Form::closable()` et `Listing::closable()`, `true` par défaut, servis sous `closable`. `false` : pas de croix.
  - Panneau (`BottomSheet` `closable`, suivi par `ProfileFormSheet` et `ListSheet`, étape par étape) : sans croix, il se
    ferme en touchant à côté ; la flèche d'une étape reste.
  - Page d'un formulaire (`ProfileFormScreen`, `BackHeader` `closable`) : sans croix ; une page qui n'avait que la
    croix (première page d'une modale, page qui se ferme) prend la flèche de retour, qui la ferme de la même façon,
    pour ne jamais laisser une page sans sortie (décidé seul).
  - Aucun formulaire ni aucune liste ne s'en sert encore.
- **Motif** : la demande ; règle `serveur-d-abord`.
- **Portée** : web (`packages/form` : `Form`, `Listing`, `FormResource`, `ListingResource`) ; app (`BottomSheet`,
  `BackHeader`, `ProfileScreenShell`, `ProfileFormScreen`, `ProfileFormSheet`, `ListSheet`, types).
- **Tranché par** : l'humain (demande dans le chat) ; la flèche à la place d'une croix seule : décidé seul.
