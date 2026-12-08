# `2026-12-08` — « Annuler » : le propriétaire dans la barre, l'action en titre, les dates dessous, sans champs de la demande

Remplace (en partie) : 2026-11-27-modifier-annuler-sans-titre (pour « Annuler »), 2026-11-21-annuler-depuis-le-detail
(les champs de la demande en lecture seule)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « formulaire annuler utiliser le proprietaire comme titre
  du panel, le titre actuel du panel devient le titre du formulaire et les date deviennent le sous titre du formulaire et
  enlever les champs dates et personnes du formulaire », puis « formulaire annuler, centrer le titre et le sous titre ».
- **Ce qui est retenu** (`offer.booking.cancel`) :
  - **la barre du panneau** : le nom affiché du propriétaire de l'offre ;
  - **le titre du formulaire** : « Annuler la demande de séjour » (ou « de visite ») ;
  - **le sous-titre** : les dates (« du 13 déc. 2026 au 16 déc. 2026 ») ;
  - **le titre et le sous-titre** sont centrés ;
  - **un seul champ** : le message, obligatoire. Les dates et les personnes, en lecture seule, sont retirées.
- **Motif** : la demande.
- **Portée** : web (`BookingCancelForm`, `BookingApiTest`). Rien dans l'app.
- **Tranché par** : l'humain
