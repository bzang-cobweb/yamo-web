# `2026-12-25` — Frontend ou backend, une même action ne se duplique pas

- **Décision** : une action qui fait la même chose depuis l'app, le back-office ou une commande passe par la même méthode de service.
  Les contrôleurs, les actions Filament et les commandes l'appellent, sans refaire la règle.
- **Motif** : demande de l'humain (« une meme action faite en frontend ou backend si elle fait la même chose on ne duplique pas »),
  après l'annulation d'une réservation, écrite quatre fois.
- **Portée** : tout le code nouveau ou modifié, web et app. Le code existant hors d'une tâche se signale, il ne se reprend pas au passage.
- **Corollaires** : la skill `une-seule-fois` dit comment faire.
- **Tranché par** : l'humain, dans le chat du 2026-12-25.
