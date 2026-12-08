# `2026-12-07` — Page d'une notification : l'encadré « Bien », vers la fiche de l'offre

Remplacée par : 2026-12-08-page-demande-voir-l-offre.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « détail notification mettre le bloc Bien avec le lien sur
  l'offre ». Proposition (toutes les notifications liées à une offre, l'app modifiée) acceptée : « oui ». Puis :
  « l'encadré servi doit indiquer le lien comme ça rien a faire coté app ».
- **Ce qui est retenu** :
  - **Serveur** (`OfferHeading::box`) : un encadré servi en tête de page.
    - Il porte `title: « Bien »`, `text` (le titre saisi de l'offre, puis son titre composé), `link: /offers/{id}` et
      `position: top`.
    - Il est posé sur le fil d'une demande, sous le statut, sur une discussion avec l'éditeur et sur les invitations
      d'avis.
  - **App** : un encadré servi avec un `link` s'ouvre au toucher, avec un chevron à droite (`DetailBoxes`, `onOpen`).
    C'est une capacité générique, faite une fois : le lien est indiqué par le serveur, et tout encadré qui en portera
    un plus tard s'ouvrira sans autre changement de l'app.
- **Motif** : la demande.
- **Portée** : web (`OfferHeading`, `BookingThreadDetailsService`, `AddOfferToMessageThread`,
  `AddBookingToReviewNotification`, textes fr/en/de, `InviteReviewsCommandTest`) ; app (types, `DetailBoxes`,
  `NotificationDetailScreen`, son test).
- **Tranché par** : l'humain
