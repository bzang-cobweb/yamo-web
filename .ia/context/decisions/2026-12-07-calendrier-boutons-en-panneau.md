# `2026-12-07` — Calendrier : les boutons des cartes ouvrent leur formulaire dans un panneau à sa hauteur

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « les boutons ouvrent le contenu dans un panel avec
  hauteur adaptée ». Le changement de l'app a été présenté, puis accepté : « Oui, modifie l'app ».
- **Ce qui est retenu** :
  - **Serveur.** `ListItem::action(…, opensIn: 'sheet')` sert `opens_in: 'sheet'` sur un bouton de carte. Les boutons
    des cartes du calendrier l'emploient : « Accepter », « Refuser », « Laisser / Modifier votre avis ».
  - **App.** Le formulaire d'un tel bouton s'ouvre dans un panneau (`FormSheet`) par-dessus le calendrier, à la
    hauteur qu'il sert (`fit_content`), au lieu de sa page en modale (`useItemActions` avec `onSheet`,
    `OfferCalendarScreen`). Une fois envoyé, le panneau se ferme, le message s'affiche, et le mois et le jour se
    rechargent.
  - **Les autres boutons de carte** s'ouvrent comme avant.
- **Motif** : la demande.
- **Portée** : web (`ListItem`, `OfferCalendar`, `OfferCalendarApiTest`) ; app (types, `useItemActions`,
  `OfferCalendarScreen`, son test).
- **Tranché par** : l'humain
