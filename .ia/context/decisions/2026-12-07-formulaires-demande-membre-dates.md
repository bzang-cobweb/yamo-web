# `2026-12-07` — « Accepter », « Refuser », « Laisser votre avis » : le membre en titre, les dates dessous

Remplace (en partie) : 2026-11-22-formulaire-logement-en-titre (le logement en titre, le membre et la date en
sous-titre)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « le titre du formulaire est le membre et le sous-titre
  les dates », puis « refuser n'a pas de titre et de sous-titre ».
- **Ce qui est retenu** :
  - **Les trois formulaires** :
    - `offer.booking.accept` (« Accepter ») ;
    - `offer.booking.refuse` (« Refuser ») ;
    - `offer.booking.review-guest` (« Laisser / Modifier votre avis »).
  - **Leur contenu** :
    - le titre est le nom affiché du membre ;
    - le sous-titre est la période de la demande (« du 17 déc. 2026 au 20 déc. 2026 ») ;
    - la barre du panneau garde son titre (« Accepter la demande », « Refuser la demande ») ;
    - sans membre, le titre d'avant.
  - **« Refuser »** sert bien son titre et son sous-titre, comme « Accepter » (vérifié sur MariaDB, et testé).
- **Motif** : la demande.
- **Portée** : web (les trois formulaires, `BookingAvailabilityTest`, `GuestReviewApiTest`, `OfferCalendarApiTest`).
  Rien dans l'app.
- **Tranché par** : l'humain
