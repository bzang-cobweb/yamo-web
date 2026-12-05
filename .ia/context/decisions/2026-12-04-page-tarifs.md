Remplacée en partie par : 2026-12-05-tarifs-hors-mon-espace.md

# `2026-12-04` — « Tarifs » : les abonnements de chaque type dans « Mon espace »

- **Type** : décision
- **Complète** : 2026-12-04-formules-abonnement.md, 2026-12-04-periode-gratuite-puis-abonnement.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « j'aimerais présenter les abonnements de chaque type » ;
  question : où ; réponse : « Page « Tarifs » dans l'app ».
- **Ce qui est retenu** :
  - « Mon espace » a un groupe « Abonnements » avec un lien « Tarifs » (icône étiquette).
  - La page : une barre d'onglets en bas, « Offres » et « Partenaires » (un onglet par type déclaré) ; chaque onglet,
    une liste servie (`subscription.pricing.offer`, `subscription.pricing.partner`) : en tête le type et la période
    gratuite (« Les 90 premiers jours sont gratuits à la publication, puis un abonnement pour rester en ligne. »), puis
    une carte par abonnement proposé dans le pays courant, la durée et le prix (« Gratuit » à 0).
  - Pour lire seulement, rien à choisir ; ouverte à tous, visiteur compris.
- **Défauts retenus sans question** : une liste par type, parce que la barre d'onglets de l'app ne passe pas de filtre à
  une liste (un filtre segmenté restait caché derrière « Filtres ») ; le groupe « Abonnements » après « Partenaire ».
- **Motif** : la demande.
- **Portée** : web : `SubscriptionPricingListing` (et `OfferPricingListing`, `PartnerPricingListing`),
  `SubscribableTypes::displayDays()`, le contrat `Subscribable::displayDays()`, `SubscriptionServiceProvider` (listes,
  groupe et lien), traductions ; tests `SubscriptionPricingTest`, `OfferApiTest` (le menu de « Mon espace »). Rien dans
  l'app ; vu dans le simulateur (les deux onglets).
- **Tranché par** : l'humain (réponse dans le chat).
