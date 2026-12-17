# `2026-12-17` — Partenaire expiré : « Paiement en attente » seul

- **Type** : décision
- **Question posée** : « partenaires cards, page et abonnement on affiche la pastille Expiré le ... uniquement si pas de
  paiement en attente » (humain, chat du 2026-12-17).
- **Décision** : sur la carte de « Mes partenaires », la page d'un partenaire et sa page « Abonnement », un partenaire
  expiré qui a un abonnement en attente de paiement n'affiche plus « Expiré le … » : « Paiement en attente » seul. Sans
  paiement en attente, « Expiré le … ». En cours (« Expire le … », « Expire dans 3 jours ») ou « Pas affiché », rien ne
  change : la pastille d'affichage reste à côté de « Paiement en attente ». La deuxième ligne du lien « Abonnement »
  de sa page dit les mêmes pastilles (« Expire dans 3 jours · Paiement en attente », « Paiement en attente »).
- **Mécanisme** : `Partner::stateTags()`, une seule règle pour `MyPartnerListing::item()` et `PartnerSpaceMenu::tags()`.
- **Portée** : serveur seulement ; test `DemoPartnersCommandTest`.
- **Tranché par** : humain.
