Remplace : 2026-12-03-periode-a-la-publication.md, 2026-12-04-periode-gratuite-puis-abonnement.md

# `2026-12-05` — Plus de période gratuite : affiché seulement avec un abonnement validé

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « un statut publié ou en ligne est faux si pas
  d'abonnement validé (gratuit ou payant) » ; puis « ne plus affecter l'abonnement gratuit par défaut et renommer les
  statuts publié et en ligne ». Il avait refusé une durée gratuite de 0 mois (« non n'autorise pas »).
- **Ce qui est retenu** :
  - publier une offre ou valider un partenaire ne pose plus aucune date (`starts_at`, `expires_at`) : seul un
    abonnement validé les pose ou les prolonge (`extendDisplay(int $months)`, `extendedDisplayEnd(int $months)`, les
    mois obligatoires) ;
  - sans dates, l'offre ou le partenaire n'est pas affiché ; « Prolonger » est proposé (`canExtendDisplay()`) ;
  - les réglages « Durée d'affichage » d'une offre et d'un partenaire sont retirés de la page Application, avec
    `Setting::offerDisplayDays()`, `partnerDisplayDays()` et `DISPLAY_DAYS_DEFAULT` ; les colonnes `*_display_days`
    restent en base, inutilisées (aucune suppression de colonne) ;
  - la page « Tarifs » a pour sous-titre « Un abonnement validé pour être affiché, choisi avec « Prolonger ». »
    (`subscription::subscription.pricing.intro`, à la place de `pricing.free`) ;
  - les fabriques `OfferFactory` et `PartnerFactory` donnent par défaut une période en cours (un mois avant, trois mois
    après) ; un test sans période passe des dates nulles.
- **Motif** : un statut « Publiée » ou « En ligne » sans abonnement validé était faux, et remplacer plus tard la
  gratuité par un abonnement payant ne doit rien changer d'autre.
- **Portée** : `HasDisplayPeriod`, `Offer`, `Partner`, `Subscribable`, `SubscribableTypes`, `Setting`,
  `SettingResource`, `SubscriptionPricingListing`, traductions, fabriques, tests.
- **Corollaires** : les offres et partenaires déjà publiés gardent leurs dates ; ceux sans dates ne sont plus affichés.
  La reprise des dates posées sans abonnement reste à décider.
- **Tranché par** : humain
