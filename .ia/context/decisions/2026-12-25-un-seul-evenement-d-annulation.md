# `2026-12-25` — Une réservation annulée : un seul évènement, client ou équipe

- **Décision** : toute annulation passe par le même code (`BookingService`) et lance le même évènement, `BookingCancelled`, que ce soit
  le client, une suspension, un compte fermé ou supprimé, ou une annonce désactivée. L'évènement porte la raison ; un seul listener
  prévient qui doit l'être.
- **Motif** : demande de l'humain (« c'est le même évènement quand le client ou l'equipe annule »). L'évènement ne partait que pour
  le client ; l'équipe prévenait directement, dans trois copies du même code.
- **Portée** : les annulations. Un refus, même d'office quand l'annonce est retirée, reste une réponse (`BookingAnswered`).
- **Corollaires** : une nouvelle façon d'annuler s'ajoute à `BookingCancellationEnum`, sans nouvel évènement. Les textes reçus par les
  membres ne changent pas.
- **Tranché par** : l'humain, dans le chat du 2026-12-25.
