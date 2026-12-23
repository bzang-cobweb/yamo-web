Remplacée par : 2026-12-23-sans-delai-de-reponse.md
# `2026-12-23` — Le délai de réponse à une réservation n'est plus un réglage

- **Type** : décision
- **Demande de l'humain** : « supprimer en backoffice "Délai de réponse à une réservation" il n'est plus utilisé » (chat du
  2026-12-23).
- **Constat** : depuis `2026-12-19-expiration-a-la-date-seule.md`, une demande n'expire plus à ce délai, mais il fixait encore
  « Réponse attendue sous … » et le rappel à l'annonceur.
- **Ce qui est retenu** : le champ est retiré du back-office ; ces deux usages gardent 48 heures, fixes
  (`BookingService::ANSWER_HOURS`). La colonne `settings.answer_hours` reste en base, plus lue.
- **Le rappel** à l'annonceur ne dit plus que la demande expire à ce délai : « Il vous reste 12 h pour répondre. » (accord de
  l'humain : « Corriger et pousser »).
- **Portée** : `offer::booking.notify.answer_reminder`, `SettingResource`, `Setting`, `BookingService::request`. Rien dans l'app.
- **Tranché par** : l'humain (retirer le réglage) ; les 48 heures fixes par Claude.
