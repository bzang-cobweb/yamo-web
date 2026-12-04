# `2026-12-04` — Sur la page « Abonnement », toucher un abonnement ouvre le fil

- **Type** : décision
- **Complète** : 2026-12-04-page-abonnement.md, 2026-12-04-fil-abonnement-partenaire-a-part.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « le clic sur card mes partenaires ouvre le fil sur les
  messages de type partenaire : est-ce une bonne idée ? maintenant il faut aussi un accès au fil des messages type
  abonnement du partenaire ». Réponse sur le premier point : oui, le fil du partenaire est sa page de gestion.
- **Ce qui est retenu** : sur la page « Abonnement » (menu de la carte de « Mes offres » et de « Mes partenaires »),
  toucher un abonnement ouvre le fil d'abonnement de l'offre ou du partenaire, à sa dernière notification que le compte
  voit (étapes et messages avec l'équipe) ; sans notification visible, la carte n'ouvre rien.
- **Motif** : un accès au fil d'abonnement à tout moment, depuis là où l'abonnement se gère.
- **Portée** : web : `SubscriptionHistoryListing` ; test `SubscriptionTest`. Rien dans l'app (le lien d'une carte vers
  une notification est déjà géré).
- **Tranché par** : l'humain (demande) ; l'entrée par la page « Abonnement » par Claude.
