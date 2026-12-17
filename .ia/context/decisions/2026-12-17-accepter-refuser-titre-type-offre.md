# `2026-12-17` — Accepter, refuser une demande : « Visite » / « Séjour » et le titre de l'offre dans la barre

- **Type** : décision
- **Question posée** : « dans formulaire refuser, accepter la visite/séjour mettre visite/séjour comme titre du panel et
  le titre de l'offre comme sous-titre du panel », puis « faire la même chose pour le formulaire annuler la visite », « pour annuler la visite les dates en sous-titre », « faire pareil pour formulaire modifier visite/séjour »
  (humain, chat du 2026-12-17).
- **Décision** : les panneaux « Accepter » et « Refuser » d'une demande ont « Visite » ou « Séjour » en titre de barre
  (avant : « Accepter la visite », « Refuser le séjour »), et le titre de l'offre dessous. L'action reste sur le bouton
  (« Accepter … », « Refuser le séjour » en rouge). Sous le client, le titre de l'offre n'est plus répété : le séjour
  (dates, voyageurs, total) et son profil (décidé seul). De même pour « Annuler » : « Visite » / « Séjour » dans la
  barre, le titre de l'offre dessous ; dans le contenu, plus de titre, le type et les dates en sous-titre (« Séjour du …
  au … ») ; le bouton « Annuler le séjour » reste. « Modifier » aussi : « Visite » / « Séjour » dans la barre, le titre de
  l'offre dessous, plus de titre dans le contenu (ses dates sont ses champs) ; le bouton « Enregistrer » reste.
- **Remplace** : l'action dans la barre (décisions 2026-12-10-accepter-visite-titre, 2026-12-10-refuser-visite-titre et
  2026-12-10-annuler-visite-titre et 2026-12-10-modifier-reservation-titre, pour le titre de la barre).
- **Mécanisme** : `BookingAcceptForm` et `BookingRefuseForm` (`navigationTitle()` : `BookingTypeEnum::label()` ;
  `navigationSubtitle()` : `ReviewPanel::title()` ; `avatar()` sans le titre de l'offre) ; `BookingCancelForm`
  (`navigationTitle()`, `navigationSubtitle()`, `title()`, `subtitle()`) ; `BookingEditForm` (`navigationTitle()`,
  `navigationSubtitle()`, `title()`).
- **Portée** : serveur seulement ; tests `BookingApiTest`, `BookingAvailabilityTest`, `OfferCalendarApiTest`.
- **Tranché par** : humain (le titre de l'offre retiré sous le client : décidé seul).
