# `2026-12-03` — Cartes de « Mes partenaires » : plus de pastille rouge « Expire dans … »

- **Type** : décision
- **Remplace en partie** : 2026-12-03-mes-partenaires-vues-expiration.md (la pastille rouge)
- **Question posée** : l'humain, dans le chat, le 2026-12-03, une fois la fin d'affichage dans le statut (« En ligne
  jusqu'au … », décision 2026-12-03-statut-en-ligne-jusqu-au) : « enlever donc le tag expire dans x ».
- **Ce qui est retenu** : plus de pastille rouge en bas des cartes ; `MyPartnerListing::expiring()`, `EXPIRING_DAYS` et
  les textes `partner.member.expiring.*` (fr/en/de) sont retirés. La date reste dans la pastille du statut.
- **Motif** : la date est déjà dans le statut.
- **Portée** : web (`MyPartnerListing`, textes `partner`, `MyPartnerApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat).
