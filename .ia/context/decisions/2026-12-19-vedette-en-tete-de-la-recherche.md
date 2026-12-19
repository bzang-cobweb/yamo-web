# `2026-12-19` — « En vedette dans la région » passe aussi en tête de la recherche de sa région

- **Remplace** (en partie) : `2026-11-25-vedettes-d-abord.md` — seules les annonces « À la une » étaient épinglées en tête.
- **Type** : décision
- **Question posée** : « faut-il aussi que les mises en vedette passent en tête de la recherche ? », puis « oui, fais-le »
  avec l'ordre proposé (humain, chat du 2026-12-19).
- **Décision** : la recherche, toujours dans une seule région, montre d'abord les annonces « À la une » (la fin de leur
  pack la plus lointaine d'abord), puis les annonces « En vedette dans la région » de cette région (de même), puis les
  autres, les plus récentes d'abord. Une annonce en vedette ailleurs n'y figure que dans sa région. L'accueil ne change
  pas (bloc « À la une » et carrousels tirés au hasard).
- **Motif** : la recherche se fait par région ; la mise en vedette régionale y a sa place, sous « À la une » qui reste
  devant partout.
- **Mécanisme** : `OfferBrowseListing::pinnedIds()` (« À la une », puis « En vedette » hors « À la une ») et `pinned()`
  dans cet ordre ; les filtres de la recherche (la région) s'appliquent aux épinglées.
- **Portée** : serveur seulement — `OfferBrowseListing`, textes `promotion.offer_boosted.intro` et `.details`,
  `offer.boosted_help` (fr, en, de), `HomeApiTest`.
- **Tranché par** : humain.
