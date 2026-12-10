# `2026-12-10` — « Client » plutôt que « membre » dans les réservations

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « remplacer le membre par le client partout », « sur les
  réservations bien sûr », « uniquement sur tout ce qui concerne les réservations », « réservations et demandes aussi ».
- **Décision** : dans tout ce qui touche une réservation ou une demande (et ses avis), celui qui réserve est « le
  client » (« guest » en anglais, « Gast » en allemand) : « Client » sur la page de la demande et au back-office,
  « Avis du client », « Noter le client », « Le client a déjà donné son avis… ». Ailleurs (profils, confidentialité,
  partenaires, « Membre depuis », « Membre identifié »), « membre » reste.
- **Motif** : la demande.
- **Portée** : textes `booking.lines.member`, `booking.resource.guest`, `booking.invite_review.not_possible`,
  `booking.space.member_review`, `guest_review.*` (fr, en, de) ; descriptions des commandes de rappel et d'invitation.
  Les clés et le code gardent `member`.
- **Tranché par** : l'humain.
