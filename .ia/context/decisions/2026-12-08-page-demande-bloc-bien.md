# `2026-12-08` — Page d'une demande : la ligne « Bien », vers la fiche de l'offre

Remplacée par : 2026-12-08-page-demande-voir-l-offre.md

Complète : 2026-12-07-page-demande.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « détail notification mettre le bloc Bien avec le lien
  sur l'offre », puis « mais le bloc discussion ouvrait bien un lien », « il n'y a toujours pas le bloc ». La capture
  du simulateur montrait la page d'une demande (`booking.{id}`), pas celle d'une notification.
- **Ce qui est retenu** : en tête des lignes de la page d'une demande, avant « Discussion », une ligne « Bien »
  (icône maison) :
  - le titre saisi de l'offre en deuxième ligne ;
  - au toucher, elle ouvre sa fiche (`/offers/{id}`) ;
  - la ligne est servie comme « Discussion » : rien à faire côté app.
- **Motif** : la demande.
- **Note** : l'encadré « Bien » de la page d'une notification (décision 2026-12-07-notification-bloc-bien) a été fait
  sur un malentendu. Son retrait est proposé à l'humain.
- **Portée** : web (`BookingSpaceMenu`, `BookingThreadTest`).
- **Tranché par** : l'humain
