# `2026-12-04` — L'encadré en tête d'une demande ou d'un abonnement : une note centrée, sans cadre ni fond

- **Type** : décision
- **Remplace** : 2026-12-04-encadre-ligne-compacte.md, 2026-12-04-encadre-colle-a-la-barre.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04, après la ligne compacte : « toujours pas convaincu » ;
  quatre autres pistes (E le statut dans la barre sans encadré, F une note centrée sans cadre comme un message système,
  G le résumé en bas au-dessus du bouton, H la carte bordée du début), F recommandée ; réponse : « mettre F ».
- **Ce qui est retenu** : le récapitulatif d'une demande et l'encadré d'un abonnement sont servis `centered`,
  `bordered: false`, sans fond ni `layout` ni `attached` : en tête de la conversation, dans les marges de la page, la
  pastille du statut, puis le titre (« 3 mois · 13 500 FCFA », « Séjour du … au … ») et le texte (« Référence … »,
  voyageurs et prix), centrés, sans cadre. Rien de nouveau dans l'app : ses capacités (`centered`, `bordered`,
  `filled`, `attached`, `layout`) restent, celles qui ne sont plus servies ici aussi.
- **Motif** : le choix de l'humain.
- **Portée** : web : `BookingThreadDetailsService`, `AddSubscriptionToNotificationThread` ; tests `BookingThreadTest`,
  `SubscriptionTest`. Rien dans l'app.
- **Tranché par** : l'humain.
