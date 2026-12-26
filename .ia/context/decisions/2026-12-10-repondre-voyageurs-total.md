Remplacée par : 2026-12-26-repondre-voyageurs-et-jours.md

# `2026-12-10` — Accepter / Refuser un séjour : les voyageurs et le total en tête

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10, après la revue des formulaires de réservation : « fais le
  1 simule les formulaires et fais moi un retour » (le 1 : montrer ce qu'on accepte).
- **Décision** :
  - « Accepter le séjour » et « Refuser le séjour » : sous l'offre et les dates, « 2 voyageurs · 175 000 FCFA ». Le
    total est celui de la page de la réservation (caution comprise), pour que les deux disent la même chose. Rien pour
    une visite : elle n'a ni voyageurs ni prix.
  - Trouvé en simulant : « Annuler » montrait la règle d'annulation (héritée) et « le 14 déc. 2026 » ; il montre
    maintenant « Visite le 14 déc. 2026 » / « Séjour du … au … », sans la règle.
- **Motif** : la demande ; l'hôte décide sur le nombre de voyageurs et le montant (comme Airbnb).
- **Portée** : serveur seulement (`Booking::answerSummary`, `BookingAcceptForm`, `BookingRefuseForm`,
  `BookingCancelForm`).
- **Tranché par** : l'humain (le 1), session (les corrections trouvées en simulant).
