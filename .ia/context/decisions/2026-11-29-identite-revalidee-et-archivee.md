# `2026-11-29` — Identité : un changement après validation est revérifié ; les photos validées sont archivées

Remplace en partie : 2026-11-25-identite-plusieurs-photos.md (« celles validées gardées » et ajout sans perte de
l'identification), 2026-11-29-identite-deux-photos.md (les photos validées comptaient dans la limite même retirées)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29.
  - Ses craintes : un utilisateur identifié pourrait remplacer sa vraie pièce par n'importe quoi, et Yamo ne pourrait
    plus fournir la vraie pièce.
  - L'erreur qu'il a vue : « … ne peut pas contenir plus que 2 éléments » en remplaçant une photo.
  - Sa contrainte : « je ne veux pas gérer ces demandes […] tout ce que je peux faire c'est sélectionner les
    utilisateurs à identifier en backoffice et le faire 1 à 1 ».
  - À la proposition, il a répondu « ok fais ça ».
- **Ce qui est retenu** (`IdentityDocumentService`) :
  - **À la validation** (« Valider l'identité » au back-office), chaque photo affichée est marquée validée (propriété
    `validated_at` du média).
  - **Après validation, l'utilisateur peut tout changer** : photos, pays, type de pièce. Tout changement retire son
    identification (`identified_at` vidé). Il réapparaît dans le filtre « Identité à vérifier », avec « en cours de
    vérification » dans l'app, et l'équipe le valide comme une première fois.
  - **Une photo validée retirée par l'utilisateur est archivée, jamais supprimée** (propriété `archived_at`).
    - Elle n'est plus affichée dans l'app et ne compte plus dans la limite de deux.
    - Elle reste au back-office, sous « Pièces validées précédemment ».
    - Elle n'est effacée qu'à la purge définitive du compte.
  - **Une photo jamais validée** retirée est supprimée, comme avant.
  - **Le filtre « Identité à vérifier »**, l'état « en cours » et le « non vérifié » du menu ne regardent que les photos
    affichées.
  - **Le sous-titre d'un compte identifié** dit « Si vous changez de pièce, elle sera vérifiée de nouveau. ».
- **Motif** :
  - aucune demande à traiter à la main : le seul geste reste de valider au back-office ;
  - un compte n'a aucun intérêt à mettre n'importe quoi, puisqu'il perd son identification ;
  - Yamo garde la pièce validée.
- **Portée** :
  - serveur : `IdentityDocumentService`, `IdentityForm`, `ProfileMenuKey`, `lang/*/identity.php` ;
  - back-office : `EditUser`, `UserForm`, `UserTable`.
- **Corollaires** :
  - La durée de conservation des pièces archivées après la purge du compte n'est pas fixée : elles partent avec le
    compte. C'est une question juridique, laissée à l'humain.
  - L'erreur « plus que 2 éléments » ne se produit plus en remplaçant une photo validée.
- **Tranché par** : l'humain (accord dans le chat)
