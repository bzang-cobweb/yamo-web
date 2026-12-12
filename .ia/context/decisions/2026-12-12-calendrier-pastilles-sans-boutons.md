# `2026-12-12` — Cartes du calendrier : les pastilles seulement sans bouton

- **Type** : décision
- **Question posée** : « sur les cards du calendrier d'une offre afficher les pastilles uniquement si pas possibilité de
  refuser, accepter ou annuler » (humain, chat du 2026-12-12).
- **Décision** : une carte du calendrier qui porte un bouton de la réservation (accepter, refuser, annuler) n'affiche
  pas ses pastilles (statut, « Répondre sous … », échéance) ; sans bouton, elle les garde. « Laisser votre avis » ne
  compte pas : il ne passe pas par ces boutons.
- **Portée** : `OfferCalendar::cards`, `ListItem::clearCounters` (paquet des formulaires) ; serveur seulement.
- **Tranché par** : humain.
