# `2026-12-02` — « Laisser un avis » depuis une notification : le formulaire dans un panneau

- **Type** : décision
- **Complète** : 2026-11-22-avis-apres-demande-terminee.md, 2026-11-26-avis-en-panneau.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « détail d'une notification laisser un avis ouvrir dans un
  panel hauteur adaptée ».
- **Ce qui est retenu** : sur la page d'une demande terminée sans avis du membre, et sur l'invitation à donner un avis,
  « Laisser un avis » sert le lien du formulaire `offer.review` (`/profile/offer.review?record={offre}`) au lieu de la
  page de l'avis : la page l'ouvre dans un panneau à la hauteur du formulaire (`fitsContent`), puis se recharge.
  (`BookingThreadDetailsService`, `BookingReviewInvitation`.) Les invitations déjà enregistrées gardent leur ancien
  lien (aucune dans la base locale).
- **Motif** : la demande.
- **Portée** : web (`BookingThreadDetailsService`, `BookingReviewInvitation`, tests). Rien dans l'app (elle ouvre déjà
  les liens de formulaire dans un panneau).
- **Tranché par** : l'humain (demande dans le chat)
