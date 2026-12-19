# `2026-12-19` — Le téléphone de l'autre partie, seulement dans le panneau ouvert depuis la réservation
Remplacée en partie par : 2026-12-19-telephone-de-cette-reservation.md (le lien porte la réservation, `?booking=`)

- **Remplace** (en partie) : `2026-12-19-telephone-sans-email.md` — où le téléphone se voit.
- **Type** : décision
- **Question posée** : « attention le téléphone est maintenant affiché sur le profil » (humain, chat du 2026-12-19) :
  il s'affichait sur toute page du membre dès qu'une réservation acceptée existait entre eux.
- **Décision** : le téléphone n'apparaît que dans le panneau ouvert par « Client » ou « Annonceur » de la page d'une
  réservation (`/members/{id}?role=…`), et seulement si une réservation acceptée existe dans ce sens (l'annonceur pour
  « Annonceur », le client pour « Client ») ; jamais sur sa page ouverte ailleurs (fiche d'une annonce, nom dans un fil),
  ni dans un panneau sans rôle ou avec le mauvais.
- **Motif** : la demande initiale (« dans la réservation quand on clique sur client ou annonceur »).
- **Portée** : serveur seulement — `MemberProfile::phone` (avec le rôle), `MemberController`, `BookingThreadTest`.
- **Tranché par** : humain.
