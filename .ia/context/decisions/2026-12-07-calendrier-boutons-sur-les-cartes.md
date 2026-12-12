Remplacée (en partie) par : 2026-12-11-calendrier-date-de-la-reservation.md

# `2026-12-07` — Calendrier : des cartes avec leurs boutons, à la place des lignes d'agenda

Remplace (en partie) :
- 2026-12-02-calendrier-lignes-agenda (les lignes d'agenda `entries`) ;
- 2026-12-02-repondre-sur-la-demande (pas de bouton dans le calendrier) ;
- 2026-11-22-demandes-date-derniere-notification (la date, pour les cartes du calendrier).

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « mettre les bouton nécessaires directement sur les cards
  du calendrier », puis « enlever la date de la demande dans le card ».
- **Ce qui est retenu** :
  - **Plus de lignes d'agenda.** Le panneau d'un jour ne sert plus `entries` : l'app montre les cartes des demandes
    (`items`), ce qu'elle faisait déjà sans `entries`.
  - **Les boutons de chaque carte** sont ceux du bas de la page de la demande, mêmes règles
    (`BookingSpaceMenu::buttons`). Côté propriétaire :
    - en attente : « Accepter » et « Refuser », chacun son formulaire ;
    - séjour terminé : « Laisser / Modifier votre avis ».
  - **La carte elle-même** ouvre la page courte de la demande (décision 2026-12-07-calendrier-page-courte).
  - **Le calendrier de « Mes offres »** (toutes ses offres) a les mêmes cartes et les mêmes boutons.
  - **La date de la dernière notification** n'est plus affichée sur les cartes du calendrier.
- **Motif** : la demande.
- **Portée** : web (`OfferCalendar`, `BookingSpaceMenu`, `OfferCalendarApiTest`, `BookingApiTest`). Rien dans l'app.
- **Tranché par** : l'humain
