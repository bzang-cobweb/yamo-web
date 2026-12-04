# `2026-12-04` — La pastille d'un partenaire : la validation, puis la période ; plus de statut « En attente de paiement »

- **Type** : décision
- **Remplace** : 2026-11-24-partenaire-attente-paiement.md (le statut de validation « En attente de paiement »)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « sur les cards mes partenaires, il y a un mélange entre
  les statuts de validation et les statuts d'abonnement » ; proposé : une information à la fois, et retirer l'ancien
  statut « En attente de paiement » ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** :
  - la pastille d'un partenaire dit, avant sa publication, sa validation (« En validation », « Refusé ») ; une fois
    publié, sa période d'affichage, comme une offre : « En ligne jusqu'au … », « En ligne, expire dans 5 jours »,
    « En ligne à partir du … », « Expiré le … », « Pas affiché » sans dates ;
  - le paiement n'y est plus : il passe par l'abonnement (compteur « Paiement en attente ») ;
  - « En attente de paiement » n'est plus un statut à choisir au back-office ni dans le filtre « Statut » des
    notifications ; gardé dans l'énumération pour d'anciennes données, il se lit « En validation » (sa note de
    formulaire aussi).
- **Motif** : la validation, la période et le paiement sont trois choses ; une pastille n'en montre qu'une.
- **Portée** : web : `PartnerStatusEnum`, `Partner::statusTag()`, `PartnerForm`, `PartnerNotificationFilter`, traductions ;
  tests `MyPartnerApiTest`, `PartnerNotificationFilterTest`. Rien dans l'app.
- **Tranché par** : l'humain.
