# `2026-12-19` — Le panneau « Client » ou « Annonceur » suit la réservation d'où il est ouvert

- **Remplace** (en partie) : `2026-12-19-telephone-panneau-reservation-seulement.md` et
  `2026-12-19-panneau-membre-note-du-role.md` — le paramètre du lien (`?role=` devient `?booking=`).
- **Type** : décision
- **Question posée** : « je vois l'adresse et le téléphone alors que la réservation n'est pas encore acceptée » (humain,
  chat du 2026-12-19) : une visite en attente montrait le téléphone de l'annonceur parce qu'un autre séjour, entre les
  mêmes comptes, était accepté. L'adresse, elle, suivait le réglage de l'annonce (« Toujours »).
- **Décision** : les blocs « Client » et « Annonceur » ouvrent `/members/{id}?booking={réservation}` ; le serveur ne
  retient cette réservation que si elle est entre ces deux comptes, en tire le rôle (la seule note de ce rôle) et ne
  montre le téléphone que si cette réservation-là est acceptée ou terminée.
- **Motif** : le téléphone se donne par réservation acceptée, pas par relation entre deux comptes.
- **Portée** : serveur (`MemberController`, `MemberProfile`, `BookingSpaceMenu`, tests) et app (`served.ts`,
  `ServedSheetHost`, `ProfileMenuLinks`, `MemberSheet`, `useMember`, `OfferService`), accordé par la demande.
- **Tranché par** : humain.
