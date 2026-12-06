# `2026-12-06` — Partenaire : la langue dans les formulaires Présentation et Contact, plus d'étape « Langue »

Complète : 2026-12-05-page-partenaire.md

- **Type** : décision
- **Question posée** : « formulaire édition partenaire présentation et contact mettre la langue directement dans chaque formulaire et annuler l'étape 1 ».
- **Ce qui est retenu** : ouverts seuls depuis « Informations » de la page du partenaire, les formulaires « Présentation » et « Contact » n'ont plus d'étape 1 « Langue » : la langue de saisie (`content_locale`, qui recharge le formulaire) est leur premier champ, et le formulaire, d'une seule étape, est servi sans étapes (2026-12-05-une-etape-sans-etapes). « Logo » reste sans langue. Le formulaire entier (création, modification complète) garde son étape « Langue ».
- **Motif** : demande de l'humain ; un écran au lieu de deux.
- **Portée** : `PartnerForm::steps()` ; servi, aucune version de l'app.
- **Corollaires** : `PartnerSpaceApiTest` (pas d'étapes, langue en tête ; validation à `steps/1`).
- **Tranché par** : humain, 2026-12-06
