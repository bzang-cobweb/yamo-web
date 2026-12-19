# `2026-12-19` — Panneau « Client » ou « Annonceur » d'une réservation : la seule note du rôle
Remplacée en partie par : 2026-12-19-telephone-de-cette-reservation.md (le lien porte la réservation, `?booking=`)

- **Type** : décision
- **Question posée** : « comment se fait-il que le client et l'annonceur sont les mêmes pour studio meublé akwa »
  (deux réservations croisées entre les deux mêmes comptes ; le panneau « Client » montrait « Note comme annonceur »,
  le client publiant aussi des annonces), puis « oui, afficher seulement la note du rôle » (humain, chat du 2026-12-19).
- **Décision** : le panneau d'un membre ouvert par « Client » d'une réservation ne montre que sa note comme client ; par
  « Annonceur », que sa note comme annonceur. Sa page entière, ouverte ailleurs, garde ses deux notes.
- **Mécanisme** : les blocs servent le rôle dans leur lien (`/members/{id}?role=client|advertiser`) ; l'app le lit
  (`resolveServed`, `MemberSheet`) et le renvoie (`GET /api/v1/members/{id}?panel=1&role=…`) ; `MemberProfile::show`
  écarte l'autre note. Un rôle inconnu est ignoré (les deux notes).
- **Portée** : serveur (`BookingSpaceMenu`, `MemberController`, `MemberProfile`, `BookingThreadTest`,
  `GuestReviewApiTest`) et app (`served.ts`, `ServedSheetHost`, `ProfileMenuLinks`, `MemberSheet`, `useMember`,
  `OfferService`), changement accordé par la demande.
- **Tranché par** : humain.
