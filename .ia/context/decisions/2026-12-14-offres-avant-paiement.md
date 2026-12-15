# `2026-12-14` — Des offres dans un pack avant son paiement

- **Type** : décision
- **Question posée** : « transformer le bouton paiement et messages en ajouter une offre » ; ce bouton n'apparaissait
  que sur un pack en attente de paiement, où le contrat interdisait d'ajouter des offres. Proposé : autoriser l'ajout
  avant paiement, ou garder la règle.
- **Réponse de l'humain** : « Autoriser l'ajout avant paiement ».
- **Remplace** : le point 2 du contrat 2026-12-14-acheter-un-pack (« aucune offre tant que le pack n'est pas validé »).
- **Ce qui est retenu** :
  - Un pack en attente de paiement reçoit des offres, dans la limite de ses places (« Ajouter des offres ») : elles y
    ont leur place, sans dates, donc pas affichées ; à sa validation il démarre et elles prennent ses dates.
  - Un pack refusé ou terminé n'en reçoit pas.
  - En bas de sa liste : « Ajouter des offres » quand il a une place et qu'une offre peut y entrer, sinon « Prolonger ce
    pack » quand c'est permis ; « Paiement et messages » n'est plus en bas, seulement dans le menu ⋮.
  - Depuis la page d'une offre (« Choisir un pack »), seuls les packs payés ou gratuits sont toujours proposés.
- **Motif** : demande de l'humain ; l'annonceur prépare son pack pendant que le paiement est vérifié.
- **Portée** : les packs d'offres.
- **Corollaires** : un pack refusé garde ses offres, sans dates, jusqu'à ce qu'il soit repris et validé ou supprimé.
