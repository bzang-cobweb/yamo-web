# `2026-12-12` — Sujets de « Messages » : au singulier, « Question », « Abonnement » avant

- **Type** : décision
- **Question posée** : « filtre sujet mettre abonnement avant messages sur une offre ; sujet réservation au singulier ;
  trouver un meilleur nom au sujet messages sur une offre » (humain, chat du 2026-12-12).
- **Décision** : les sujets « Concerne : Offres » du filtre de « Messages » sont, dans l'ordre, « Réservation »,
  « Abonnement », « Question » (en : Booking, Subscription, Question ; de : Buchung, Abonnement, Frage). « Question »
  remplace « Messages sur une offre » : c'est ce qu'un visiteur demande sur une offre avant de réserver, et le nom au
  singulier va avec les autres sujets.
  Le filtre caché de l'offre (« Messages » de sa page) garde aussi le fil de son abonnement, pour que le sujet
  « Abonnement » y montre quelque chose ; ses messages non lus comptent dans « 3 messages non lus » du lien.
- **Motif** : la demande.
- **Portée** : `Modules/Conversation/lang/*/list.php` (`topics`), `OfferServiceProvider` (ordre), `Offer::aboutOffer` ;
  serveur seulement.
- **Corollaires** : « Messages » de la barre de « Mes offres » (`aboutOffersOf`) reste sans les fils d'abonnement.
- **Tranché par** : humain (le nom « Question » proposé par la session).
