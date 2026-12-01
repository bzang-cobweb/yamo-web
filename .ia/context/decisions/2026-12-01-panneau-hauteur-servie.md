Remplacée en partie par : 2026-12-01-creer-liste-hauteur-contenu.md (« Créer une liste » à la hauteur du formulaire)

# `2026-12-01` — La hauteur d'un panneau est servie : adaptée au contenu, sinon maximale

- **Type** : décision
- **Complète** : 2026-11-26-panneaux-taille-maximale.md, 2026-12-01-panneau-favoris-servi.md
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « ajouter la possibilité de dire qu'on ouvre sur un
  panel adapté au contenu mais par défaut prend toute la hauteur ».
- **Ce qui est retenu** :
  - Un formulaire (`Form::fitsContent()`) et une liste (`Listing::fitsContent()`) disent comment s'ouvrir dans un
    panneau : `true`, à la hauteur de leur contenu, jusqu'à la taille maximale ; `false` par défaut, à la taille
    maximale. Servi sous `fit_content`.
  - App : le panneau d'un formulaire (`ProfileFormSheet`) et celui d'une liste (`ListSheet`, et le formulaire qu'il
    ouvre) suivent `fit_content` ; les écrans ne fixent plus la hauteur (`fitContent` retiré de `ProfileFormSheet`).
    Une liste adaptée au contenu prend la hauteur de ses cartes (`List`, `ProfileListScreen` `fit`).
  - Comportement gardé : les formulaires qui s'ouvraient à leur hauteur la servent (`OfferReviewForm`,
    `OfferMessageForm`, `BookingAnswerForm`, `BookingAcceptForm`, `BookingCancelForm`, `BookingEditForm`,
    `BookingRefuseForm`, `BookingInviteReviewForm`). « Enregistrer dans une liste » et « Créer une liste » restent à la
    taille maximale.
  - Hors champ : les panneaux des champs (date, choix) et ceux propres à l'app, qui ne montrent pas un contenu servi.
- **Motif** : la demande ; règle `serveur-d-abord`, la hauteur décidée par le serveur.
- **Portée** : web (`packages/form` : `Form`, `Listing`, `FormResource`, `ListingResource` ; formulaires du module
  Offer) ; app (`ProfileFormSheet`, `ListSheet`, `ProfileListScreen`, `List`, types, écrans qui ouvraient un
  formulaire en panneau).
- **Tranché par** : l'humain (demande dans le chat)
