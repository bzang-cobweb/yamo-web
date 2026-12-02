# `2026-12-02` — « Bloqué » en anthracite

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « bloqué pas très visible avec cette couleur ».
- **Ce qui est retenu** : une couleur à part pour un jour bloqué, anthracite `#3C4048` (app, `TONE_COLORS.blocked`) ; le
  serveur sert la teinte `blocked` pour le point du jour, la légende et la pastille des lignes d'offres du calendrier
  de toutes ses offres ; la case et la légende du calendrier d'une offre la prennent aussi. Le gris `neutral` reste
  pour les autres pastilles. Une app qui ne connaît pas `blocked` retombe sur le gris.
- **Motif** : le gris `#8A8F98` était trop pâle en petit point.
- **Portée** : web (`OfferCalendar`, `OfferCalendarApiTest`) ; app (`StatusTag`, `MonthGrid`, `OfferCalendarScreen`,
  test).
- **Tranché par** : l'humain (signalement) ; l'anthracite : décidé seul.
