# `2026-12-26` — La note compte dans l'ordre des locations meublées

**Décision** : dans une recherche « Location meublée » seule, les annonces qui suivent « À la une » et « En vedette » se rangent par score : la
note à partir de 3 avis, rapprochée de 4 tant qu'il y a peu d'avis, et 0,3 de plus pendant les 30 jours qui suivent la première publication.
Le même score choisit les places restantes d'« À la une » sur l'accueil. Toute autre recherche reste par date.

**Tranché par** : l'humain, le 2026-12-26 (« utiliser la note que dans les recherches de meublés ça fait sens non ? », puis « Valider le
contrat »).

**Motif** : seuls les séjours reçoivent des avis. Une location au mois, une colocation ou une vente n'en aura jamais : les classer avec des
meublés notés les ferait descendre sans recours.

**Portée** : la recherche (`offer.browse`) et le bloc « À la une ». Pas le carrousel d'une région, qui reste un tirage au hasard, ni les annonces
d'un membre ou d'un partenaire. Rien dans l'app mobile.

**Corollaires** : les absences ne comptent jamais dans l'ordre. Le score n'est montré à personne. Ses nombres sont dans `OfferRank`, sans réglage au
back-office ; les changer demande `review:refresh-summaries --all`. Contrat : `specs/2026-12-26-ordre-des-annonces-par-note.md`.
