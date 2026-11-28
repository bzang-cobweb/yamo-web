# Nuit du 2026-11-28 (troisième) — Yamo
Branche : nuit/2026-11-28-3 (web depuis main@fa980b00, mobile depuis main@814d6ed)
État : terminée avec réserves

## Ce qui attend votre attention
- **Rien n'a été vu dans le simulateur** : prouvé par les tests et par l'API locale.
- **Numéro enregistré avant le code** : un compte connecté peut réserver, non vérifié, un numéro libre qui n'est pas
  le sien. Le vrai titulaire s'inscrit toujours par SMS et le reprend par code, mais ne peut plus le donner comme
  « autre contact » d'une inscription par e-mail tant qu'il est réservé.
- Un numéro déjà porté (non vérifié) par un autre compte n'apparaît dans la liste qu'après le code (index unique).
- Un numéro supplémentaire vérifié promu principal par « Changer de numéro » repasse non vérifié jusqu'au code.
- Icônes retirées du seul sous-menu « Informations personnelles ».
- Dossier non suivi `database/migrations/migration-viewer/` (autre session) laissé en place.

## Fait
- Pages du profil (contrat `specs/2026-11-28-profil-pages.md`) : sous-menu sans icônes, pseudonyme retiré de « Mes
  informations », titres de page (Adresse e-mail, Changer de numéro, Mot de passe, Identification, Supprimer mon
  compte), numéros enregistrés avant le code, tous les pays pour la résidence et l'identité, type de pièce en liste,
  suppression du compte (avertissement en note), page « Code de confirmation » (croix, sans bouton) pour tous les
  codes du profil. Web `8504384b`, `3879fa31`, `ab425c38`, `dc2aca13`, `236360eb` ; mobile `957caa0`.
- Preuves : web 1052 tests verts, Pint propre ; mobile tsc propre, 76 suites / 505 tests verts ; API locale confrontée
  au contrat ; qa-check **GO** (`qa-check.md`, 3 mineurs).

## Reste à faire
- Voir les écrans dans l'app ; les suspens du contrat.
- Rien n'est poussé ni mergé : les branches `nuit/2026-11-28-3` attendent votre relecture.

## Décidé seul
- Section « Ce que j'ai décidé seul » du contrat ; décisions `2026-11-28-profil-pages`,
  `2026-11-28-numero-enregistre-avant-le-code`, `2026-11-28-app-page-du-code`.

## Défauts trouvés
- Corrigé à l'intégration : la page du mot de passe portait le libellé du lien au lieu de « Mot de passe ».
