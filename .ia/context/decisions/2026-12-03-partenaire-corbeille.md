# `2026-12-03` — Un partenaire supprimé va en corbeille

- **Type** : décision
- **Complète** : 2026-12-03-partenaire-supprimer.md (le message change)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « faut-il le mettre en corbeille ? » ; proposition :
  oui, comme les offres et les comptes ; réponse : « Oui, en corbeille ».
- **Ce qui est retenu** :
  - `Partner` en suppression douce (`deleted_at`, migration `2026_12_03_150000_add_soft_deletes_to_partners`) :
    « Supprimer » de « Mes partenaires » le retire de partout (sa page répond 404, il sort des listes), ses membres
    restent rattachés.
  - Back-office : les partenaires supprimés restent visibles (`getEloquentQuery` sans le filtre), filtre « corbeille »,
    « Restaurer » sur la ligne, en masse et sur la page d'édition ; comme les offres.
  - Confirmation : « Supprimer ce partenaire ? Sa page, ses statistiques et ses membres disparaîtront pour tout le
    monde. Seul le support pourra le restaurer. » (fr/en/de).
- **Motif** : rattraper une suppression par erreur.
- **Portée** : web (migration, `Partner`, `PartnerResource`, `PartnerTable`, `EditPartner`, textes `partner`,
  `MyPartnerApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (choix dans le chat).
