# `2026-12-06` — Terrain : surface et titre foncier obligatoires

Complète : 2026-12-06-vente-mecanique.md

- **Type** : décision
- **Question posée** : « surface et titre foncier du terrain obligatoire ».
- **Ce qui est retenu** : la surface est obligatoire pour un terrain (loué ou vendu), facultative pour les autres biens ; le titre foncier (oui / non) est obligatoire pour un terrain à vendre (il n'apparaît que là). Nouveau dans le moteur de formulaires : `Field::requiredWhen(field, values)` (servi en `required_when`, règle `required_if`) ; l'app marque le champ « * » dès que la condition est remplie.
- **Motif** : demande de l'humain.
- **Portée** : `packages/form` (`Field`), app `DynamicForm`, `RentalDomain::attributes` ; tests `OfferApiTest`, `FieldConditions.test.tsx`.
- **Tranché par** : humain, 2026-12-06
