# `2026-12-04` — « Prolonger » : la note dans les mots du type, sans libellé au-dessus des cartes

- **Type** : décision
- **Remplace en partie** : 2026-12-04-prolonger-titre-note.md (la note « Affiché jusqu'au … »)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « la note dans le formulaire pour partenaire doit être en
  ligne jusqu'au xxxxx et pour une offre Publiée jusqu'au xxxxx », puis « enlever le label abonnement ».
- **Ce qui est retenu** :
  - La note du formulaire « Prolonger » : « En ligne jusqu'au 4 déc. 2026 » pour un partenaire, « Publiée jusqu'au 4
    déc. 2026 » pour une offre, toujours avec la date (pas de compte à rebours) ; hors de sa période, « Plus affiché
    pour l'instant. ». Les mêmes textes que leurs pastilles, donnés par le trait (`displayUntilDateLabel()`).
  - Le libellé « Abonnement » au-dessus des cartes n'est plus affiché ; il reste lu par l'accessibilité.
- **Motif** : la demande.
- **Portée** : web : `HasDisplayPeriod::displayUntilDateLabel()`, contrat `Subscribable`, `SubscriptionExtendForm`
  (`notice()`, `hideLabel()`), traduction `form.until` retirée ; test `SubscriptionTest`. Servi par le serveur.
- **Tranché par** : l'humain (demande dans le chat).
