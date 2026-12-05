# Nuit du 2026-12-05 (deuxième) — Stay (web)
Branche : nuit/2026-12-05-2 (depuis main@79dffab7)
État : en cours

## Ce qui attend votre attention

- Rien n'a été regardé dans l'app : seul le contenu servi est testé (la carte, la page, ses liens, son menu).
- Comme pour les partenaires, une app sans l'écran de page servie perd les actions de la carte d'une offre.

## Fait

- **« Mes offres » sur le modèle de « Mes partenaires »** (contrat `specs/2026-12-05-mes-offres-comme-mes-partenaires.md`) :
  - commits dc14334e (contrat) et 8f537e95 (page de l'offre, carte, décision, tests) ;
  - `OfferSpaceApiTest` (2 tests) ; 8 tests de la carte réécrits sur la page ; toute la suite passe (1163 tests) ;
  - vérification indépendante : en cours.

## Reste à faire

- Vérification indépendante de la page de l'offre, puis clôture du contrat.

## Décidé seul

- La photo reste en haut de la carte d'une offre ; seule la structure change (la carte ouvre la page, plus de menu).
- « Informations » ouvre le formulaire entier : enregistrer une seule étape effacerait aujourd'hui les autres valeurs et
  les photos.
- Pas de « Membres », « Validation » ni « Historique » sur la page d'une offre : rien d'équivalent.
- Pas de lien « Demandes » : le calendrier (qui les compte) et les compteurs de la carte y mènent.
- Le lien « Abonnement » d'une page est partagé (`ExtendAction::pageTarget`) par les pages d'offre et de partenaire.

## Défauts trouvés

(rien encore)
