Remplacée par : 2026-12-12-tri-par-periode.md

# `2026-12-02` — « Mes réservations » : les réservations en cours d'abord, par arrivée

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « d'autres propositions ou améliorations pour mes
  réservations et le détail d'une réservation ? » ; sept pistes ; réponse : « 1,2,3,4 et 5 » (celle-ci : la 1).
- **Ce qui est retenu** : `BookingListing::query` trie d'abord les demandes encore en cours (en attente ou acceptées,
  dernier jour pas passé), la plus proche arrivée en tête ; puis les autres (annulées, refusées, expirées, terminées),
  la plus récente arrivée en tête. Avant : par date de demande.
- **Motif** : voir d'abord ce qui arrive bientôt.
- **Portée** : web (`BookingListing`, `BookingApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (choix dans le chat) ; la place des annulées à venir (avec les autres) : décidé seul.
