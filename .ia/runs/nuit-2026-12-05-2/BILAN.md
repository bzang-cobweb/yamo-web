# Nuit du 2026-12-05 (deuxième) — Stay (web)
Branche : nuit/2026-12-05-2 (depuis main@79dffab7)
État : terminée avec réserves

## Ce qui attend votre attention

- Rien n'a été regardé dans l'app : seul le contenu servi est testé (la carte, la page, ses liens, son menu).
- Comme pour les partenaires, une app sans l'écran de page servie perd les actions de la carte d'une offre.

## Fait

- **« Mes offres » sur le modèle de « Mes partenaires »** (contrat `specs/2026-12-05-mes-offres-comme-mes-partenaires.md`) :
  - commits dc14334e (contrat) et 8f537e95 (page de l'offre, carte, décision, tests) ;
  - `OfferSpaceApiTest` (2 tests) ; 8 tests de la carte réécrits sur la page ; toute la suite passe (1163 tests) ;
  - vérification indépendante : GO, 0 écart bloquant ; ses deux écarts mineurs corrigés (note d'une offre qui ne
    montre pas ses avis ; « Retirer » au lieu de « Supprimer ») ;
  - contrat clos.

## Reste à faire

- Voir la page de l'offre dans l'app (simulateur), puis fusionner la branche si elle convient.
- En suspens du contrat : modifier une seule étape d'une offre, un historique des modifications, un lien « Demandes ».

## Décidé seul

- La photo reste en haut de la carte d'une offre ; seule la structure change (la carte ouvre la page, plus de menu).
- « Informations » ouvre le formulaire entier : enregistrer une seule étape effacerait aujourd'hui les autres valeurs et
  les photos.
- Pas de « Membres », « Validation » ni « Historique » sur la page d'une offre : rien d'équivalent.
- Pas de lien « Demandes » : le calendrier (qui les compte) et les compteurs de la carte y mènent.
- Le lien « Abonnement » d'une page est partagé (`ExtendAction::pageTarget`) par les pages d'offre et de partenaire.

## Défauts trouvés

- Corrigés (relevés par la vérification) : la note d'une offre qui ne montre pas ses avis apparaissait dans
  « Statistiques » ; « Supprimer » ne correspondait pas à la confirmation « Retirer cette offre ? ».
