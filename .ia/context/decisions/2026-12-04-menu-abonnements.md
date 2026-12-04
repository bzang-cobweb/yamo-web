Remplacée en partie par : 2026-12-04-tarifs-en-panneau.md (« Tarifs » ouvre la liste dans un panneau)

# `2026-12-04` — « Tarifs » dans le menu ⋮ de « Mes offres » et de « Mes partenaires »

- **Type** : décision
- **Complète** : 2026-12-04-page-tarifs.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « dans les 3 petits points de mes offres et de mes
  partenaires ajouter un lien abonnements qui dirige vers la page qui présente les abonnements de chaque type », puis
  « est-ce une bonne idée ? » ; réponse : oui (là où l'hôte voit son compte à rebours), mais « Tarifs » plutôt
  qu'« Abonnements » (une action « Abonnements » laisserait croire qu'on en prend un) ; « ok mets tarifs ».
- **Ce qui est retenu** : le menu ⋮ de la barre du haut de « Mes offres » et de « Mes partenaires » a, après
  « Ajouter », « Tarifs », qui ouvre la page des abonnements sur l'onglet du type : « Offres » depuis « Mes offres »,
  « Partenaires » depuis « Mes partenaires ». Aussi pour un compte qui ne peut pas ajouter.
- **Motif** : la demande.
- **Portée** : web : `OfferListing::headerActionsFor`, `MyPartnerListing::headerActionsFor`, traduction
  `subscription.pricing.menu` ; tests `OfferApiTest`, `MyPartnerApiTest`. Rien dans l'app. Pas vu dans le simulateur
  (en cours d'usage par l'humain).
- **Tranché par** : l'humain (dans le chat).
