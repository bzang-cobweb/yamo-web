# `2027-01-01` — « Vos avis » de l'annonceur : le client en tête, la date après la note

- **Type** : décision
- **Remplace** : 2026-12-18-vos-avis-hote-auteur-puis-voyageur.md
- **Demande de l'humain** : « vos avis côté annonceur cards : personne comme dans avis à donner et déplacer date après la note ».
- **Ce qui est retenu** : la photo et le nom du client en tête, l'annonce en gras, le séjour, puis « ★ (3,3) · la date », le texte. Plus l'annonceur lui-même.
- **Motif** : la date suit l'auteur de l'avis. Dans « Avis clients », le client donne l'avis : la date est sous son nom. Dans « Vos avis », c'est l'annonceur qui le donne, le client est celui qui est noté : sous son nom, la date semblerait être la sienne ; elle suit donc la note.
- **Corollaires** : « Avis clients » garde la date sous le nom du client ; ne pas aligner les deux (précisé par l'humain le 2027-01-01).
- **Portée** : `MyReviewsListing::guestHeadedCard()`, une seule carte pour les trois onglets de l'annonceur.
- **Tranché par** : l'humain.
