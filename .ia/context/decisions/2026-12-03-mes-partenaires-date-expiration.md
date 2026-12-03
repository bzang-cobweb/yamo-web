Remplacée par : 2026-12-03-statut-en-ligne-jusqu-au.md

# `2026-12-03` — Cartes de « Mes partenaires » : toujours la date de fin d'affichage

- **Type** : décision
- **Complète** : 2026-12-03-mes-partenaires-vues-expiration.md (la pastille rouge reste)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « toujours afficher la date d'expiration ».
- **Ce qui est retenu** : sous la ligne de chaque carte, en gris, sa période d'affichage, le même texte que l'encadré de
  sa page de gestion (`Partner::periodText()`, sorti de l'écouteur) : « Affiché jusqu'au 23 février 2027 »,
  « Affiché du … au … », « Affiché à partir du … », « Affichage terminé le … » ; sans date, « Sans date de fin »
  (`partner::partner.member.period.none`, fr/en/de). La pastille rouge « Expire dans … » reste dans les 14 derniers jours.
- **Motif** : la demande.
- **Portée** : web (`Partner`, `AddPartnerToNotificationThread`, `MyPartnerListing`, textes `partner`,
  `MyPartnerApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat) ; le texte repris de l'encadré et « Sans date de fin » : décidés seuls.
