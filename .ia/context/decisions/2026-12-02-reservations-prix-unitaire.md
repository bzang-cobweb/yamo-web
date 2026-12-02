# `2026-12-02` — « Mes réservations » : le prix à l'unité, ni nuits ni total

- **Type** : décision
- **Remplace en partie** : 2026-12-02-reservations-carte-recentree.md (les nuits et le total sur la ligne grise)
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « ne pas mettre le nombre de nuit et remplacer le prix
  total par le prix par jour ou par mois ».
- **Ce qui est retenu** : sous « Séjour du … au … » / « Visite le … », les voyageurs et le prix à l'unité avec son unité
  (« 1 voyageur · 30 000 FCFA / jour », « 150 000 FCFA / mois ») : le prix figé de la demande (`unit_price`, dans sa
  devise) et l'unité de l'offre ; sans prix figé, celui de l'offre. Plus de nuits (clé `list.nights` retirée) ni de
  total.
- **Motif** : la demande.
- **Portée** : web (`BookingItem`, textes, `BookingApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat) ; le prix figé de la demande plutôt que celui de l'offre : décidé
  seul.
