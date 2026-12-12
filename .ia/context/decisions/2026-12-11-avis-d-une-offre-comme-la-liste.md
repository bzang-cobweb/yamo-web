# `2026-12-11` — « Avis » d'une offre : la liste « Avis clients »

Remplace (en partie) : 2026-12-07-avis-proprietaire-page-demande.md — le lien « Avis » de la page d'une offre.

- **Type** : décision
- **Question posée** : « reprendre aussi avis » (humain, chat du 2026-12-11), après la demande de présenter
  « Messages » et « Réservations » de la page d'une offre comme leurs listes.
- **Décision** : « Avis » de la page d'une offre ouvre la liste « Avis clients » du profil (`offer.my_reviews`, rôle
  annonceur) limitée à cette offre par un filtre caché `offer` : mêmes vues (« À donner », « Vos avis », « Avis sur vos
  offres »), mêmes cartes, mêmes panneaux. Ouverte sur « À donner » s'il y en a pour cette offre, sinon sur les avis
  reçus. Le filtre caché `reviews` de la liste des réservations, qui n'avait que cet usage, est retiré.
- **Motif** : la demande ; avant, une liste de séjours terminés à part, différente de celle du profil.
- **Portée** : `MyReviewsListing` (filtre `offer`), `OfferSpaceMenu::page`, `ReceivedBookingListing` ; serveur seulement.
- **Corollaires** : la deuxième ligne du lien (« 1 avis à donner ») ne change pas. Les clés de traduction
  `offer.space.bookings_count` et `guest_review.stays_count`, devenues inutiles, sont retirées.
- **Tranché par** : humain.
