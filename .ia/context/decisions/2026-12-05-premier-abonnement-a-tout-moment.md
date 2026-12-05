# `2026-12-05` — Le premier abonnement se choisit à tout moment

Remplace : 2026-12-03-prolonger-offre.md (en partie : le délai, pour un premier abonnement)

- **Type** : décision
- **Question posée** : « ajouter abonnement si premier abonnement » (page de l'offre).
- **Ce qui est retenu** : `HasDisplayPeriod::canExtendDisplay()` (offres et partenaires) : publié et **sans aucun abonnement encore** (`hasNoSubscriptionYet()`, quel que soit le statut), le premier se choisit tout de suite, même pendant la période gratuite loin de sa fin. Une fois un abonnement pris, le délai des derniers jours s'applique comme avant.
- **Motif** : demande de l'humain ; un seul domicile, suivi par la règle `extend`, la carte, le bouton du bas, le formulaire et la page « Abonnement ».
- **Portée** : offres et partenaires publiés ; le bouton du bas de leur page (« Choisir un abonnement ») apparaît aussi dans ce cas.
- **Corollaires** : `CountryAndDisplayPeriodTest`, `OfferVisibilityApiTest::test_the_owner_extends_an_offer_ending_soon_ended_or_without_dates` (le délai vérifié sur une cible déjà abonnée, plus le cas du premier).
- **Tranché par** : humain (le besoin) ; session (le domicile, partenaires compris), 2026-12-05
