# Nuit du 2026-11-28 (deuxième) — Yamo
Branche : nuit/2026-11-28-2 (web depuis main@359ceb29, mobile depuis main@6901ad3)
État : terminée avec réserves

## Ce qui attend votre attention
- **Rien n'a été vu dans le simulateur** : prouvé par les tests et par l'API locale, pas à l'écran.
- **Pseudonyme** : le « Prénom d'usage » est la colonne `name` (pseudonyme unique, généré à l'inscription) ; il est donc
  toujours rempli et « Non renseigné » n'apparaît pas pour lui.
- **Contact d'urgence** : le paragraphe « pays, région, code postal » semblait recopié de la résidence ; aucun champ
  d'adresse ajouté. L'édition préremplissait déjà les champs.
- **« Mes données »** : le code ne part qu'à un e-mail vérifié ; sans lui, la demande est refusée (vérifier l'e-mail
  d'abord).
- **Ancienne suppression d'un numéro sans code** (`DELETE me/phones/{id}`) : gardée pour les anciennes versions de
  l'app, plus proposée par la liste.
- Menu ⋮ des numéros : un seul lien (« Ajouter »), la demande en annonçait deux.
- Dossier non suivi `database/migrations/migration-viewer/` (autre session) laissé en place.

## Fait
- Panneau de connexion et profil (contrat `specs/2026-11-28-panneau-et-profil.md`) : titres par étape, code sans
  libellé ni bouton, retour dans l'en-tête, « Essayer autrement » en bouton, titres centrés, accueil après la
  connexion ; ligne grise sous les liens du profil, « Prénom d'usage », e-mail, numéros (Vérifier / Changer /
  Supprimer par code, menu ⋮), mot de passe, résidence avec pays, « Mes données » par code, suppression du compte.
  Web `2a86f1c2`, `379f1575`, `d640a842`, `0cad01c4`, `8662e582` ; mobile `76fbc45`, `08aaea1`, `d22d4c4`,
  `cdcb4d7`, `241a2bc`, `814d6ed`.
- Défaut corrigé : la résidence n'était pas préremplie quand sa région n'était pas du pays courant.
- Preuves : web 1044 tests verts, Pint propre ; mobile tsc propre, 76 suites / 500 tests verts ; API locale confrontée
  au contrat ; qa-check **GO** (`qa-check.md`, 2 mineurs notés au contrat).

## Reste à faire
- Voir les écrans dans l'app ; les suspens du contrat.
- Rien n'est poussé ni mergé : les branches `nuit/2026-11-28-2` attendent votre relecture.

## Décidé seul
- Section « Ce que j'ai décidé seul » du contrat ; décisions `2026-11-28-*` du registre.
- Branche `nuit/2026-11-28-2` : `nuit/2026-11-28` existait déjà.

## Défauts trouvés
- `openapi.json` toujours non régénérable (erreurs antérieures) ; noté.
