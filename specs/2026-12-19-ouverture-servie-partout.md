# 2026-12-19 — Le serveur dit comment s'ouvre chaque lien

Validation : validé par l'humain le 2026-12-19 (« garder les trois, je valide le contrat »), avec les défauts des trois
points à trancher.

## Ce que j'ai compris

Demande de l'humain (chat du 2026-12-19) : « partout où on a un lien, on doit pouvoir choisir si on l'ouvre comme page ou
panel », « comme ça on n'aura plus à modifier l'app pour cela », « donc la ressource envoie les informations sur comment
on l'ouvre ».

Aujourd'hui, l'inventaire de l'app (`mobile/src`) compte une quarantaine d'endroits qui ouvrent quelque chose servi par
le serveur, par **quatre ouvreurs différents** (`useItemActions`, `openServedLink`, `useServedEntry` des pages servies,
`go`/`act` des fils), avec des règles qui divergent :

- `opens_in: page` vaut une vraie page à certains endroits, la modale à d'autres, et le menu utilise un booléen `page` ;
- sans `opens_in`, le défaut change d'un endroit à l'autre (modale, panneau, page) ;
- `opens_in: sheet` ne marche souvent que pour un formulaire : un profil de membre, une liste ou une page servie en
  panneau ne marchent qu'à quelques endroits ;
- une dizaine d'endroits ignorent `opens_in` (lien sur une carte, ligne d'une fiche, liens sous un formulaire, boutons
  d'un fil, en-tête d'une page servie…) ;
- certains écrans n'ont pas de quoi ouvrir un panneau (la page d'un profil, « Mon espace », les pages servies pour leur
  menu ⋮ et leur icône de barre).

Demain : **tout lien servi porte sa façon de s'ouvrir, et l'app la respecte partout, pour toute sorte de cible.** Le
serveur peut alors passer n'importe quel lien de page en panneau (ou l'inverse) sans nouvelle version de l'app.

| Sujet | Lecture retenue |
|---|---|
| Ce qui s'ouvre | Cinq sortes de cibles : un formulaire (`/forms/{nom}?record=`), une liste servie (`/lists/{nom}` + filtres), une page servie (`/pages/{nom}`), le profil d'un membre (`/members/{id}`), un écran de l'app (`/offers/12`, `/conversations/…`). |
| Comment | `opens_in` : `page` (vraie page, flèche de retour), `sheet` (panneau à la hauteur du contenu), `modal` (la feuille plein écran d'aujourd'hui pour les formulaires). Un écran de l'app (fiche d'une annonce, fil) ne s'ouvre qu'en page. |
| Sans `opens_in` | Le comportement d'aujourd'hui à cet endroit, pour qu'une app plus ancienne et le serveur actuel ne changent rien à l'écran. Le serveur devient explicite partout où il sert un lien. |
| Côté app | Un seul ouvreur (`openServed`) et un seul hôte de panneaux, posé une fois à la racine de l'app : il sait montrer en panneau un formulaire, une liste, une page servie, un profil. Tous les endroits passent par lui. |
| Côté serveur | Un seul fabricant de cibles (`AppScreen`, étendu : `form`, `list`, `page`, `member`, `screen`, chacun avec son `opens_in`) ; toutes les ressources et listes servent leurs liens par lui. |
| À l'écran, à la livraison | Rien ne change de place : chaque lien garde l'ouverture qu'il a aujourd'hui, mais servie par le serveur. Les changements viendront ensuite, demande par demande, côté serveur seulement. |

## Découpage prévu

1. Audit serveur (`bza-dev:auditor`) : tous les liens servis (ressources, listes, pages servies, fils, notifications)
   et ce qu'ils servent aujourd'hui.
2. App : l'ouvreur unique et l'hôte de panneaux racine (formulaire, liste, page servie, profil) ; puis chaque endroit de
   l'inventaire passe par eux (cartes, boutons, menus ⋮, icônes de barre, pieds de page, lignes de fiche, carrousels,
   liens sous un formulaire, boutons et liens d'un fil, en-têtes de page). Tests.
3. Serveur : `AppScreen` étendu ; chaque lien servi avec son `opens_in` explicite, égal au comportement actuel. Tests.
4. Vérification sur l'émulateur Android et le simulateur iPhone des parcours principaux ; QA indépendante
   (`bza-dev:qa-check`).
5. Décision au registre ; guide court « comment servir un lien » dans la skill `serveur-d-abord`.

## Critères de succès (état observable)

- Pour chacune des cinq sortes de cibles, à chaque endroit de l'inventaire, le serveur peut servir `page` ou `sheet` (et
  `modal` pour un formulaire), et l'app l'ouvre ainsi, sans nouvelle version de l'app.
- Un test de l'app par sorte de cible et par façon d'ouvrir, sur l'ouvreur unique ; les écrans n'ouvrent plus rien
  autrement.
- À la livraison, chaque écran s'ouvre comme aujourd'hui (vérifié sur les deux appareils pour les parcours principaux).
- Une app d'avant ce chantier continue de fonctionner avec le nouveau serveur.
- Les suites web et app passent ; aucune dépendance ajoutée.

## Points à trancher

1. **La modale** — on garde trois façons (`page`, `sheet`, `modal`) ou seulement deux (`page`, `sheet`, la modale
   devenant soit l'une soit l'autre) ? Défaut : trois, pour ne rien changer à l'écran à la livraison.
2. **Les écrans de l'app** (fiche d'une annonce, fil de messages, galerie) — page seulement, ou aussi en panneau ?
   Défaut : page seulement (ce sont des écrans complets, avec leur barre et leurs propres panneaux).
3. **Les panneaux dédiés existants** (« Avis », « Membres », « Statistiques », « Info » d'un fil) — on les laisse tels
   quels ou on les range aussi derrière l'ouvreur unique ? Défaut : on les laisse, hors de ce chantier.

## Ce que j'ai décidé seul

- Sans `opens_in`, le comportement actuel de chaque endroit (pas un défaut unique) : rien ne bouge à la livraison.
