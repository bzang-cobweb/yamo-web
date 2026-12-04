# `2026-12-04` — « Prolonger » : combien de jours avant la fin, réglé par type

- **Type** : décision
- **Remplace en partie** : 2026-12-03-prolonger-offre.md (les 7 derniers jours, fixes),
  2026-12-03-statut-compte-a-rebours.md (les 7 jours du compte à rebours, fixes)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « à partir de combien de temps le lien prolonger apparaît
  pour chaque type ? » ; réponse : 7 jours, les mêmes pour tous, dans le code ; proposition : un réglage par type ;
  « Oui, fais un réglage par type ».
- **Ce qui est retenu** : page Application, onglet « Affichage » : « « Prolonger » d'une offre » et « « Prolonger » d'un
  partenaire », en jours avant la fin d'affichage (0 à 365 ; vide : 7). « Prolonger » apparaît à partir de ce nombre de
  jours, et reste après la fin.
- **Défaut retenu sans question** : le compte à rebours des pastilles (« expire dans 5 jours ») suit le même réglage :
  il commence quand « Prolonger » apparaît.
- **Motif** : la demande.
- **Portée** : web : migration `2026_12_14_120000_add_extend_days_to_settings`, `Setting::offerExtendDays()` et
  `partnerExtendDays()`, `SettingResource`, traductions ; trait `HasDisplayPeriod` (`extendDays()` par type, plus de
  `DISPLAY_EXPIRING_DAYS`), `Offer`, `Partner` ; tests `CountryAndDisplayPeriodTest`, `ApplicationTest`. Rien dans l'app.
- **Tranché par** : l'humain (dans le chat).
