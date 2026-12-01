# `2026-12-01` — « Documents demandés » en cases à cocher, comme « Règles »

- **Type** : décision
- **Question posée** : « dans le formulaire d'une offre affiche les documents demandés comme les règles ».
- **Réponse** : la demande elle-même.
- **Ce qui est retenu** : le champ `documents` du logement est servi en `checkbox_group` (cases à cocher dans un cadre, comme `rule_flags`) au lieu de `multiselect` (liste déroulante « Choisir… »). La valeur enregistrée ne change pas (liste des documents cochés), la validation non plus ; aucun changement côté app, qui affiche déjà ce type. Au back-office, le champ devient aussi une liste de cases dans un cadre, comme « Règles ».
- **Motif** : la demande de l'humain ; l'app est servie par le serveur (`.ia/rules/serveur-d-abord.md`).
- **Portée** : `RentalDomain` (`Field::checkboxGroup('documents')`), test du formulaire dans `OfferApiTest`.
- **Corollaires** : aucun.
- **Tranché par** : humain
