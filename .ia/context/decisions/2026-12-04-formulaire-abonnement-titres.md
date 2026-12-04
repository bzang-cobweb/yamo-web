# `2026-12-04` — Formulaire « Prolonger » : « Abonnement » en titre du panneau, le nom en titre du formulaire

- **Type** : décision
- **Complète** : 2026-12-04-prolonger-titre-note.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « formulaire abonnement, mettre abonnement comme titre
  du panel, le nom du partenaire ou titre de l'offre comme titre du formulaire ».
- **Ce qui est retenu** : `navigationTitle()` « Abonnement » (le titre du panneau) ; `title()` reste le nom du partenaire
  ou le titre de l'offre, affiché en gras en tête du formulaire ; la note et la description dessous, inchangées.
- **Motif** : la demande.
- **Portée** : web : `SubscriptionExtendForm` ; test `SubscriptionTest`. Rien dans l'app (`navigation_title` déjà géré).
- **Tranché par** : l'humain (demande dans le chat).
