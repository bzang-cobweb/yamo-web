Remplacée en partie par : 2026-12-05-statut-notification-partout.md

Remplace en partie : 2026-12-03-statut-en-ligne-jusqu-au.md, 2026-12-05-deux-pastilles.md (la pastille sous le titre du fil)

# `2026-12-05` — Le fil d'un partenaire montre le statut de sa validation

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « mettre le statut de l'abonnement dans détail
  notification abonnement et statut validation dans détail notification partenaire ».
- **Ce qui est retenu** :
  - la page d'une notification de partenaire (son fil, « Validation » de sa page) montre sous le titre, pour ses comptes,
    le statut de sa validation (`Partner::statusTag()` : « En validation », « Validé », « Refusé ») ; avant : validé,
    son affichage (« Affiché jusqu'au … ») ;
  - la page d'une notification d'abonnement (son fil, « Abonnement ») montre déjà le statut de l'abonnement en tête
    (« En attente », « Validé », « Refusé », décision 2026-12-04-encadre-statut-seul) : inchangée ;
  - l'affichage reste sur la carte de « Mes partenaires » et sous « Abonnement » de la page du partenaire ;
    `Partner::statusTagUntil()`, devenu inutile, est retiré.
- **Motif** : chaque fil montre le statut de ce qu'il suit.
- **Portée** : `AddPartnerToNotificationThread`, `Partner`, tests ; aucun changement de l'app.
- **Tranché par** : humain
