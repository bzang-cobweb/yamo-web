Remplacée (en partie) par : 2026-12-24-un-seul-bouton-d-avis.md

# `2026-12-12` — L'annonceur peut noter le client en premier ; chacun lit l'avis de l'autre une fois le sien donné

Remplace : 2026-12-08-laisser-avis-apres-le-membre.md

- **Type** : décision
- **Question posée** : « un propriétaire peut noter le client en premier, il faut juste que personne ne voit l'avis de
  l'autre tant que les 2 n'ont pas donné leur avis » (humain, chat du 2026-12-12).
- **Décision** :
  - « Laisser votre avis » est proposé à l'annonceur dès la fin du séjour, que le client ait donné son avis ou non
    (bas de la page, à côté de « Inviter à donner un avis » ; carte passée ; « Avis à donner ») ;
  - à l'aveugle des deux côtés : la note de l'annonceur n'est lisible par d'autres que lui qu'une fois l'avis du client
    donné, ou le délai des avis passé (`GuestReview::scopeRevealed`, comme `OfferReview::scopeRevealed`) — la note de
    voyageur sur la page d'un membre et dans son résumé n'en tient compte qu'alors ;
  - le message « Vous avez été noté » ne donne pas la note tant que le client peut encore donner son avis : il dit que
    l'annonceur l'a noté et qu'il la lira une fois le sien donné.
- **Inchangé** : sur la page de la réservation, chacun voit « Déjà donné » sans le lire tant qu'il peut donner le sien
  (décision 2026-12-08-avis-a-l-aveugle) ; l'avis du client sur l'offre se publie après celui de l'annonceur ou au bout
  du délai (décision 2026-12-08-avis-publie-apres-le-proprietaire) ; les deux avis se figent une fois tous deux donnés.
- **Portée** : `BookingSpaceMenu::leaveReview`, `ReviewsToGive::asOwner`, `GuestReview`, `MemberProfile`,
  `GuestReviewed` et ses textes (fr, en, de). Serveur seulement.
- **Tranché par** : humain.
