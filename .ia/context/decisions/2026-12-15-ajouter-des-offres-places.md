# `2026-12-15` — « Ajouter des offres » : « nom du pack · x/y places »

- **Type** : décision
- **Question posée** : « formulaire ajouter des offres: nom du pack . x/y places » (humain, chat du 2026-12-15).
- **Décision** : sous « Ajouter des offres », le nom du pack puis ses places occupées sur ses places : « Les terrains à
  vendre · 1/5 places » (au lieu de « 4 places libres sur 5 »). Sans nom, « Pack 5 offres · 1/5 places ».
- **Motif** : la demande.
- **Portée** : serveur seulement — `PackAddForm::subtitle`, clé `pack.places_used` (fr, en, de) à la place de
  `pack.free_places_of`, qui ne servait qu'ici ; `MyPacksTest`.
- **Tranché par** : humain.
