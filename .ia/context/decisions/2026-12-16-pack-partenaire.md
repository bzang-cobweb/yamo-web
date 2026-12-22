Remplacée en partie par : 2026-12-22-abonnement-au-partenaire.md

# `2026-12-16` — Un partenaire s'abonne par un pack à lui, d'une place

- **Type** : décision
- **Question posée** : « insérer maintenant aussi une ligne de type partner dans subscription_packs avec toujours
  max_items à 1 », puis « abonnement partner comme celui des offres mais toujours max_items à 1 » ; « oui aux trois,
  lance le pack partenaire » (humain, chat du 2026-12-16).
- **Décision** : un partenaire a un pack `partner` d'une place (`partners.subscription_pack_id`), dont il est l'unique
  membre et dont il recopie les dates, comme une offre :
  - créé à son premier abonnement (l'abonnement gratuit d'office compris), avec ses dates actuelles ; détenu par le
    compte qui le prend, sinon son premier administrateur ; tous ses administrateurs le gèrent ;
  - les abonnements suivants prolongent le même pack : il garde toujours le même ; le pack suit sa dernière formule
    validée (décision 2026-12-16-pack-suit-sa-derniere-formule) ;
  - ses abonnements (`user_subscriptions`) et son fil d'abonnement sont ceux du pack ; le fil se présente comme celui du
    partenaire (nom, logo, « Abonnement · 1 mois », en-tête vers sa page) ; « Validation » reste sur le partenaire ;
  - rien ne change dans l'app : « Choisir un abonnement », ses formules, sa page ; la référence reste « PA » ;
  - le pack d'un partenaire n'est ni dans « Mes packs », ni dans « Concerne : Offres » de « Messages » (dans
    « Partenaires ») ; il n'a pas de page, ne se renomme, ne se remplit ni ne se supprime ; au back-office, « Partenaire ».
  - les partenaires déjà abonnés reçoivent leur pack par migration (leurs abonnements et leur fil y passent).
  Le morph `subscribable` de `user_subscriptions` devient inutile (tout passe par un pack) : à retirer ensuite.
- **Mécanisme** : contrat `OwnsPack` (Partner) ; `Partner::subscriptions()` lit ceux de son pack ;
  `SubscriptionService::ownPackFor()` et `request()` ; `SubscriptionPack::owner()` à qui le pack délègue titre, statut,
  comptes, fil ; `SubscriptionPackPolicy` ; `ExtendAction` ; écouteurs d'en-tête ; filtres et recherche de « Messages » ;
  migrations `2026_12_24_100800_add_subscription_pack_to_partners` et `2026_12_24_100900_move_partner_subscriptions_to_packs`
  (réversibles).
- **Portée** : serveur seulement, migration de données ; tests `SubscriptionPackTest`, `SubscriptionTest`,
  `FreePlanByDefaultTest`, `ConversationFiltersTest`, `PartnerSpaceApiTest`, `CountryAndDisplayPeriodTest`.
- **Tranché par** : humain.
