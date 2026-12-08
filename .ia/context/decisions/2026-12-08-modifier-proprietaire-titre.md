# `2026-12-08` — « Modifier » : le propriétaire dans la barre, l'action en titre, centrée

Remplace (en partie) : 2026-11-27-modifier-annuler-sans-titre (pour « Modifier »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « formulaire modifier la demande de visite, le
  proprietaire devient le titre du panel et le titre du panel devient le titre du formulaire centrer ».
- **Ce qui est retenu** (`offer.booking.edit`) :
  - **la barre du panneau** : le nom affiché du propriétaire de l'offre ;
  - **le titre du formulaire** : « Modifier la demande de visite » (ou « de séjour »), centré ;
  - pas de sous-titre ; les champs ne changent pas.
- **Motif** : la demande. C'est la même présentation que « Annuler » (décision 2026-12-08-annuler-proprietaire-titre),
  qui hérite de ce formulaire et garde ses dates en sous-titre.
- **Portée** : web (`BookingEditForm`, `BookingApiTest`). Rien dans l'app.
- **Tranché par** : l'humain
