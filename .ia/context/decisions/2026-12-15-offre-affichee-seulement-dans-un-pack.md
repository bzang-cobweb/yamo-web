# `2026-12-15` — Une offre n'est affichée que dans un pack

- **Type** : décision
- **Question posée** : « pourquoi on a encore des offres qui sont affichées alors qu'elles ne sont dans aucun pack ? »,
  puis, entre « Règle + nettoyage » et « Nettoyage seul » : « Règle + nettoyage » (humain, chat du 2026-12-15).
- **Constat** : 30 offres affichées sur 40 n'étaient dans aucun pack et n'avaient aucun abonnement. Elles gardaient des
  dates posées avant les packs : la migration `2026_12_10_110000_display_period_at_publication` (90 jours aux offres
  publiées) et la démo (`DemoSeeder::displayPeriods`, 90 jours aux offres publiées sans période, à chaque passage). La
  suppression des abonnements d'offres (contrat 2026-12-14-acheter-un-pack) avait laissé ces dates.
- **Décision** :
  - **Règle** : une offre n'est affichée que dans un pack, dans la période d'affichage. Ses dates seules ne suffisent
    plus. `HasDisplayPeriod` reçoit une colonne obligatoire (`displayHolderColumn()`), `subscription_pack_id` pour une
    offre, aucune pour un partenaire ; elle compte dans les scopes et dans les méthodes (pastille « Pas affichée »).
  - **Démo** : chaque propriétaire de démonstration a un pack « Démo » en cours (formule de 20 offres du pays), où
    entrent ses offres publiées hors pack ; rejoué, il repart d'aujourd'hui une fois arrivé à son terme.
  - **Nettoyage local** : les dates des 35 offres hors pack de la base locale sont effacées (10 offres restent
    affichées, toutes dans un pack). La démo n'a pas été rejouée en local, pour garder les offres « Dans aucun pack » du
    compte de démonstration.
  - **Tests** : la fabrique d'offres met une offre fabriquée avec des dates dans son propre pack d'une place, sur une
    formule inactive ; `unpacked()` l'en retire.
- **Motif** : une offre hors pack ne doit jamais être affichée, quelle que soit l'origine de ses dates.
- **Portée** : serveur — `HasDisplayPeriod`, `Offer`, `OfferFactory`, `DemoSeeder`, tests (`OfferApiTest`,
  `OfferSpaceApiTest`, `ConversationFiltersTest`, `DemoSeederTest`) ; base locale.
- **Tranché par** : humain.
