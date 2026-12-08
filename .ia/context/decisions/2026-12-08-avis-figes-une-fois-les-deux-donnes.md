# `2026-12-08` — Les deux avis d'un séjour sont figés une fois tous deux donnés

Remplace (en partie) : 2026-12-02-avis-modifiable-14-jours.md (retirer son avis « toujours possible, même figé »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « du coup est-ce qu'il ne faut pas bloquer la
  modification d'un avis une fois que les 2 ont donné leur avis ? », puis « le membre ne peut plus supprimer ou modifier
  son avis sur la page de l'offre une fois que les 2 ont donné leurs avis ».
- **Ce qui est retenu** : sur un séjour, dès que l'avis du membre (`offer_reviews`) et celui du propriétaire
  (`guest_reviews`) sont donnés, ni l'un ni l'autre ne se modifie (`isEditable()` faux), et le membre ne retire plus le
  sien (`OfferPolicy::deleteReview`, « Retirer » absent de la fiche). Refus : « Les deux avis sont donnés : ils ne se
  modifient plus. ». Avant, le délai des avis (14 jours) s'applique comme avant ; le retrait reste possible après le
  délai tant que le propriétaire n'a pas donné le sien.
- **Motif** : la demande ; les avis se lisent à l'aveugle (décision 2026-12-08-avis-a-l-aveugle) : les modifier une fois
  lus permettrait de répondre à l'autre.
- **Portée** : web (`OfferReview`, `GuestReview`, `OfferPolicy`, `BookingPolicy`, `OfferDetailResource`, traductions
  fr/en/de). Rien dans l'app : les blocs deviennent de simples lignes.
- **Tranché par** : l'humain
