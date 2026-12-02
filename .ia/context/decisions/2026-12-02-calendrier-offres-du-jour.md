# `2026-12-02` — Calendrier de toutes mes offres : une ligne par offre, plus les demandes

- **Type** : décision
- **Remplace en partie** : 2026-12-02-calendrier-sans-erreur.md (les demandes regroupées par offre)
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « un membre sera aussi un agent immobilier qui gère donc
  plusieurs offres. Que penses-tu si sur chaque offre de la liste on rajoute le statut (3 demandes en attente, ...) et
  on ne met plus la liste » ; proposition détaillée ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** :
  - Le jour choisi du calendrier de toutes ses offres sert `offers` : une ligne par offre qui a, ce jour-là, une
    demande en attente ou acceptée, ou le jour bloqué ; sa photo, son titre, son titre composé, ses pastilles
    (« Chevauchement » rouge, « N en attente » orange, « N acceptée(s) » vert, « Bloqué » gris).
  - Ordre : chevauchements, puis demandes en attente, puis le reste ; chacun par titre.
  - La ligne ouvre le calendrier de l'offre sur ce jour (`/offers/{id}/calendar?day=AAAA-MM-JJ`) : on y répond et on
    y bloque. Plus de cartes ni de boutons dans la vue de toutes ses offres ; `groups` retiré.
  - `items` reste servi à plat (avec le titre de l'offre) pour une app qui ne connaît pas `offers`.
  - App : `OfferCalendarScreen` accepte `day` (son mois ouvert, ce jour montré), la route lit `?day=`.
- **Motif** : un agent gère beaucoup d'offres ; on n'agit plus jamais dans une vue qui mélange les offres.
- **Portée** : web (`OfferCalendar`, textes `offer::booking.calendar.offer_tags`, `OfferCalendarApiTest`) ; app
  (`OfferCalendarScreen`, route `offers/[id]/calendar`, types, test).
- **Tranché par** : l'humain (accord dans le chat) ; l'ordre, les offres retenues, le lien sur le jour : décidé seul.
