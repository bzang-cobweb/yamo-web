# `2026-12-20` — Le nom d'un partenaire : 30 caractères au plus

- **Remplace** (en partie) : `2026-11-24-partenaire-nom-slogan-50.md` — pour le nom seulement ; le slogan reste à 50.
- **Type** : décision
- **Question posée** : « limiter à 30 caractères max le nom du partenaire » (humain, chat du 2026-12-20).
- **Décision** : le nom d'un partenaire se saisit en 30 caractères au plus, dans l'app (formulaire du partenaire, son
  compteur) comme au back-office ; au-delà, l'enregistrement est refusé. Aucun nom existant ne dépasse en local.
- **Portée** : serveur seulement — `Partner::NAME_MAX_LENGTH`, lu par les deux formulaires ; tests `MyPartnerApiTest`,
  `PartnerResourceTest`.
- **Tranché par** : humain.
