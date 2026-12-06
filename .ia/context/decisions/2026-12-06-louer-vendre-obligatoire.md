Remplacée par : 2026-12-06-vente-type-offre.md

# `2026-12-06` — « Louer ou vendre » obligatoire

Complète : 2026-12-06-vente-mecanique.md

- **Type** : décision
- **Question posée** : « formulaire offre le champ louer ou vendre n'est pas obligatoire ».
- **Ce qui est retenu** : `transaction` est obligatoire dans le formulaire de l'offre (astérisque), « Louer » choisi d'office ; un envoi sans valeur est refusé. Une offre d'avant la vente, sans valeur enregistrée, reste lue comme à louer (conditions, filtres) ; au back-office, un champ à valeur par défaut (liste, segmenté, radio) l'affiche quand l'enregistrement n'a pas de valeur.
- **Motif** : demande de l'humain.
- **Portée** : `RentalDomain::attributes`, `FieldComponent` (back-office) ; tests qui créent une offre : `transaction` envoyé.
- **Tranché par** : humain, 2026-12-06
