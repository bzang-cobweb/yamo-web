# `2026-12-06` — Pas de « Règles » pour un terrain, même loué

Complète : 2026-12-06-filtres-selon-bien-transaction.md, 2026-12-06-vente-sans-regles.md

- **Type** : décision
- **Question posée** : la recherche cache « Règles » pour un terrain, mais le formulaire d'un terrain à louer demandait encore l'étape « Règles » ; « Pour un terrain à louer, que faire des « Règles » ? » — « Retirer du formulaire ».
- **Ce qui est retenu** : un terrain (à louer comme à vendre) n'a pas de règles : l'étape « Règles » du formulaire, ses champs (cases de règles, documents) et son lien dans « Informations » ne sont proposés qu'à un bien bâti en location ; sa fiche n'a pas de section « Règles », ni l'âge minimum (`Domain::hasRules`).
- **Motif** : réponse de l'humain ; le formulaire, la fiche et la recherche disent la même chose.
- **Portée** : `RentalDomain` (champs `rule_flags`, `documents`, étape « Règles », `hasRules`), `Domain::hasRules`, `OfferDetailResource`, `OfferApiTest`.
- **Tranché par** : humain, 2026-12-06
