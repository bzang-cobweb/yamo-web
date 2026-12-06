# `2026-12-06` — Le serveur décide où s'ouvre un formulaire de la fiche : panneau ou page

Complète : 2026-12-06-demande-hauteur-adaptee.md

- **Type** : décision
- **Question posée** : « page publique offre, ouvrir formulaire demande avec hauteur adaptée » → « ça s'ouvre toujours sur une page » → « mais ce n'est pas le serveur qui détermine dans quoi ouvrir le formulaire ? » → « alors c'est le serveur qui doit le décider, faire de même pour avis et envoyer un message si ce n'est pas fait ».
- **Constat** : l'app ouvrait « Réserver » sur une page qu'elle avait en dur (`/offers/[id]/book`) ; l'avis et « Envoyer un message » en panneau, par habitude de l'app ; le serveur ne disait rien.
- **Ce qui est retenu** : sur la fiche d'une offre, le serveur sert pour chaque formulaire son `link` (`/profile/<formulaire>?record=…`) et `opens_in` : `sheet` (un panneau, à la hauteur que sert le formulaire) ou `page`.
  - « Réserver » / « Demander une visite » : `booking.link`, `booking.opens_in` = `sheet` (`form` reste pour les apps plus anciennes) ;
  - l'avis (donner, modifier) : `reviews.write` = `{link, opens_in: sheet}`, `null` quand il ne peut pas en donner ;
  - « Envoyer un message » : `opens_in` = `sheet` pour le formulaire, `page` pour une conversation déjà ouverte.
  L'app suit `opens_in` (`openServedLink`, `FormSheet.tsx`) ; sans indication, elle garde son comportement d'avant (page pour « Réserver », panneau pour l'avis et le message).
- **Motif** : règle du projet (serveur d'abord) ; passer de la page au panneau, ou l'inverse, se fera ensuite sans nouvelle version.
- **Portée** : web `OfferDetailResource` (constantes `OPENS_IN_SHEET`, `OPENS_IN_PAGE`) ; app `FormSheet.openServedLink`, `OfferDetailScreen`, `SectionAction`, types de l'offre. **Demande une nouvelle version de l'app** (une fois).
- **Corollaires** : web `BookingApiTest`, `OfferReviewApiTest`, `OfferMessageApiTest` ; app `OfferDetailScreen.test.tsx`. Le calendrier des dates s'ouvre par-dessus le panneau de « Réserver » : à vérifier à l'écran.
- **Tranché par** : humain, 2026-12-06
