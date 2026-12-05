# `2026-12-05` — Page d'un partenaire : la ligne sous le nom, sur une seule ligne

- **Type** : décision
- **Complète** : 2026-12-05-page-partenaire.md
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « sur la première page, afficher la description sur une
  seule ligne ».
- **Ce qui est retenu** : l'en-tête sert `subtitle_lines` (1 pour la page d'un partenaire) : la ligne sous le nom (le
  slogan, sinon la description) est coupée après une ligne. L'app suit le nombre servi, 2 s'il est absent (avant : 2
  fixé dans l'app).
- **Motif** : un en-tête court, comme la carte (`subtitleLines(1)`) ; servi, pour le changer sans nouvelle version.
- **Portée** : `PartnerSpaceMenu` ; app : `ProfileSubMenuScreen`, type `ProfileSubMenuHeader` (même version que
  2026-12-05-page-partenaire).
- **Tranché par** : humain
