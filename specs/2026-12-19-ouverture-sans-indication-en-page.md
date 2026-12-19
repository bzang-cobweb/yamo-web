# 2026-12-19 — Sans `opens_in`, une page

Validation : validé par l'humain le 2026-12-19 (« Je valide ») ; point tranché : « si une liste s'ouvre en panneau le
clic sur un élément de la liste ne peut pas ouvrir une page. l'app ne fait rien c'est côté serveur qu'on corrige si le
cas existe ».

## Ce que j'ai compris

Demande de l'humain (chat du 2026-12-19) : « si opens_in absent on affiche en page c'est la règle. donc mettre opens_in
partout là où il n'y est pas et qu'on n'affiche pas une page ».

Aujourd'hui l'app, sans `opens_in`, décide selon l'endroit : modale pour un formulaire, panneau pour les actions du haut
d'une liste, pour un formulaire ou un profil dans un fil, pour tout formulaire d'une liste déjà montrée dans un panneau.
Demain : **une seule règle dans l'app, absent = page** ; tout ce qui ne s'ouvre pas en page le dit, servi par le
serveur. À l'écran, rien ne change à la livraison.

| Endroit (app) | Aujourd'hui sans `opens_in` | Demain, servi |
|---|---|---|
| Formulaire d'une action de carte, d'un toucher, d'un pied, d'une ligne de menu, d'un bouton de page servie | modale | `modal` |
| Actions du menu ⋮ du haut d'une liste (liste, formulaire) | panneau | `sheet` |
| Lien de création lié à un enregistrement | panneau | `sheet` (déjà servi) |
| Formulaire ou profil touché dans un fil | panneau | `sheet` (déjà servi) |
| Lien sous un formulaire | modale | `modal` (déjà servi) |
| Tout formulaire d'une liste montrée **dans un panneau** | panneau | `sheet`, servi par la liste |
| Ligne du menu du profil avec l'ancien `page: true` | page | rien (absent) |

## Découpage prévu

1. App : `openServed` sans `fallback` (absent = page, un formulaire compris) ; `menuHref` idem ; les écrans n'ont plus de
   défaut propre. Tests.
2. Serveur : les constructeurs (`ListItem`, `Listing` actions d'en-tête, création, pied, menus du profil et des pages
   servies) servent `modal` ou `sheet` là où l'app ne montrait pas une page. Tests.
3. Vérification sur les deux appareils, QA indépendante, clôture.

## Critères de succès

- Dans l'app, aucune autre règle que « absent = page » (plus de défaut par endroit).
- Chaque lien servi qui ne s'ouvre pas en page porte son `opens_in` ; à l'écran, chaque endroit s'ouvre comme avant.
- Suites web et app vertes ; aucune dépendance.

## Point à trancher

Une même liste peut être une page ou être montrée dans un panneau (« Mes annonces », les avis d'un profil, les tarifs) :
ses formulaires s'ouvrent aujourd'hui en panneau dans le second cas. Une page ouverte sous un panneau resterait cachée
derrière lui. Le serveur ne sait pas où la liste est montrée.

## Ce que j'ai décidé seul

- Un seul endroit côté serveur donne sa modale à un formulaire servi sans indication : `AppScreen::withFormOpenings()`,
  posé sur les réponses des listes, des menus et pages servies, du calendrier et du profil d'un membre (un formulaire
  nommé, `{form, record}`, ou un lien `/forms/…` ; l'ancien `page: true` reste une page).
- Les actions du haut d'une liste servent `sheet` (`ListingResource`) ; un fil sert `sheet` pour un formulaire ou un
  profil, jusqu'aux liens de son texte et aux auteurs de ses messages.
- La seule liste montrée en panneau qui ouvre un formulaire sans le dire, « Créer une liste » du panneau du cœur, sert
  `sheet`.
- « Donner un avis » sans lien servi n'ouvre plus rien : l'app ne compose plus le lien du formulaire.

## Ce qui a été fait

- App : `openServed` sans défaut par endroit (absent = page) ; `menuHref` idem, un lien `/forms/…` d'un menu compris ;
  les auteurs et les liens du texte d'un fil passent leur `opens_in`. Tests : leurs données décrivent le serveur.
- Serveur : `AppScreen::withFormOpenings`, actions d'en-tête en `sheet`, fils complétés, `WishlistPickerListing` ;
  tests (`AppScreenTest`).
- Suites : web 1306 vertes, mobile 763 vertes, `tsc` sans erreur ; aucune dépendance.
- Vu sur Android : « Ajouter une adresse » toujours en modale.
- QA indépendante : GO, 0 bloquant (`.ia/runs/2026-12-19-ouverture-sans-indication-en-page/qa-check.md`) ; ses trois
  mineurs corrigés.
- Guide de la skill `serveur-d-abord` mis à jour.

## Ce que je n'ai pas vérifié

- Sur appareil, chaque endroit un à un (seul l'ajout d'une adresse est vu) ; l'iPhone pas revu pour ce chantier.
- Les réponses du serveur hors listes, menus, calendrier, profil et fils : balayées par recherche, pas appelées.

## Ce qui reste en suspens

- Une liste nouvelle montrée dans un panneau devra servir `sheet` sur ses formulaires : le serveur ne sait pas où elle
  est montrée.
