Remplacée en partie par : 2026-12-05-deux-pastilles.md

Remplace : 2026-12-03-mes-partenaires-date-expiration.md

# `2026-12-03` — Partenaire en ligne : « En ligne jusqu'au … » dans la pastille

- **Type** : décision
- **Complète** : 2026-12-03-encadre-sans-vues-clics.md (l'encadré n'a plus que la pastille)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « on affiche la date d'expiration seulement si un
  partenaire est en ligne ; que penses-tu si on faisait dans le statut En ligne jusqu'au xxx ? » ; avis : oui, date
  courte ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** :
  - `Partner::statusTagUntil()` : en ligne avec une fin d'affichage à venir, « En ligne jusqu'au 23 févr. 2027 » (date
    courte `ll`) ; sans fin, ou passée, « En ligne » ; les autres statuts, leur libellé seul. Sur la carte de « Mes
    partenaires » et dans l'encadré de sa page de gestion (qui n'a plus de titre).
  - Plus de ligne de période sous la carte ni dans l'encadré : `Partner::periodText()` et les textes
    `partner.member.period.*` sont retirés. La pastille rouge « Expire dans … » reste.
  - Filtres et back-office : « En ligne » tout court.
- **Motif** : la date dit jusqu'à quand il est en ligne ; une ligne de moins sur la carte.
- **Portée** : web (`Partner`, `MyPartnerListing`, `AddPartnerToNotificationThread`, textes `partner`, tests). Rien dans
  l'app.
- **Tranché par** : l'humain (accord dans le chat).
