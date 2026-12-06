# `2026-12-06` — Le panneau « Demander » d'une meublée à sa hauteur maximale

Remplace (en partie) : 2026-12-06-demande-hauteur-adaptee.md (pour une meublée)

- **Type** : décision
- **Question posée** : « hauteur du panel plus adaptée au contenu », « demander visite hauteur adaptée mais pas pour demander », puis « je veux juste que le panel s'ouvre avec sa hauteur max ».
- **Ce qui est retenu** : le formulaire d'une nouvelle demande qui propose séjour ou visite (une location meublée, bouton « Demander ») s'ouvre dans un panneau à sa hauteur maximale (`fit_content` à `false`) ; « Demander une visite » (une seule sorte de demande) garde un panneau à la hauteur de ses champs.
- **Motif** : demande de l'humain ; les champs changent avec le choix séjour / visite.
- **Portée** : `OfferBookingForm::fitsContent`, `BookingApiTest`. L'app : rien.
- **Tranché par** : humain, 2026-12-06
