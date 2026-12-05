# « Mes offres » sur le modèle de « Mes partenaires »

Validation : non — exécuté en mode nuit le 2026-12-05

## Demande

Dans le chat, le 2026-12-05 : « en mode nuit, appliquer la même structure mes partenaires sur mes offres (cards, page de
détail, ... ) ».

## Ce que j'ai compris

- Une carte de « Mes offres » ouvre, comme celle d'un partenaire, la **page de l'offre** : une page de gestion servie
  (sous-menu du profil `offer.{id}`), présentée comme le profil.
- La carte n'a plus de menu ⋮ : ce qu'il contenait passe sur la page (Voir, Calendrier, Publier ou Dépublier,
  Prolonger, Abonnement, Retirer). Elle garde ce qu'elle montre : photo, statut, affichage, note, vues, favoris,
  adresse, prix et ses compteurs (demandes en attente, notifications non lues).
- La page de l'offre : en tête sa photo, son titre et sa ligne de type ; des liens « Informations » (le formulaire de
  l'offre), « Calendrier » (avec les demandes en attente), « Abonnement » (comme pour un partenaire), « Statistiques »
  (vues, clics, favoris, avis) ; un menu ⋮ « Voir la page publique », « Publier » ou « Dépublier », « Supprimer » ; en
  bas « Prolonger l'abonnement » ou « Choisir un abonnement » quand c'est proposé.
- Tout est servi : aucune nouvelle capacité de l'app.

## Découpage

1. `OfferSpaceMenu` (module Offer) : la page `offer.{id}` et `offer.{id}.stats`, inscrite dans `ProfileSubMenus`.
2. Le lien « Abonnement » d'une page, domicilié dans `ExtendAction` et partagé par la page d'un partenaire et celle
   d'une offre.
3. La carte de « Mes offres » : lien vers la page, sans menu.
4. Tests, décisions, bilan.

## Critères de succès (état observable)

- Toucher une carte de « Mes offres » ouvre la page de l'offre ; la carte ne sert plus d'actions et garde ses pastilles,
  ses chiffres et ses compteurs.
- La page de l'offre n'est servie qu'à son propriétaire (un autre compte : 404) et montre l'en-tête, les liens, le menu
  ⋮ et le bouton du bas décrits plus haut, chacun seulement quand il est permis (publier, dépublier, supprimer,
  prolonger).
- « Statistiques » montre les vues, les clics, les favoris et la note.
- La page d'un partenaire ne change pas.
- Toute la suite de tests passe ; aucun changement dans l'app mobile.

## Ce que j'ai décidé seul

- La photo reste en haut de la carte (une photo de logement, pas un logo) ; seule la structure change (la carte ouvre
  la page, plus de menu).
- « Informations » ouvre le formulaire entier de l'offre, pas une étape par lien : modifier une seule étape effacerait
  aujourd'hui les autres valeurs et les photos (le service et la route n'enregistrent qu'une offre entière). Une étape
  par lien demande d'abord de rendre l'enregistrement partiel sûr.
- Pas de « Membres » (une offre n'a qu'un propriétaire), ni de « Validation » (pas de validation par l'équipe), ni
  d'« Historique » (aucune modification d'offre n'est gardée) : rien à montrer.
- Les demandes en attente se suivent par « Calendrier » (sa deuxième ligne les compte) et par les compteurs de la
  carte : un lien de la page ne sait pas ouvrir les notifications filtrées sans nouvelle capacité de l'app.
- Page réservée au propriétaire (règle `update`), avec un domaine actif, comme la liste.
- « Statistiques » ne montre la note que si l'offre montre ses avis (publiée), comme sa carte ; « Retirer » garde le mot
  des offres (la page d'un partenaire dit « Supprimer »).

## Ce qui a été fait

- Commits dc14334e (contrat), 8f537e95 (page de l'offre, carte, décision `2026-12-05-page-offre`, tests) et les retouches
  de la vérification, sur la branche `nuit/2026-12-05-2`.
- `OfferSpaceApiTest` (accès, en-tête, liens, statistiques, menu selon les règles, sans domaine) ; 8 tests de la carte
  réécrits sur la page sans affaiblir leur règle ; toute la suite passe (1163 tests).
- Vérification indépendante : GO, 0 écart bloquant (`.ia/runs/nuit-2026-12-05-2/02-qa-check-page-offre.md`) ; ses deux
  écarts mineurs (note d'une offre qui ne montre pas ses avis, libellé « Supprimer ») corrigés.

## Ce que je n'ai pas vérifié

- L'affichage dans l'app : la page (en-tête avec une photo dans un rond, lignes, menu ⋮, bouton du bas) n'a pas été
  regardée dans le simulateur.
- Une version de l'app sans l'écran de page servie : la carte n'y offre plus d'actions.

## Ce qui reste en suspens

- Modifier une seule étape d'une offre depuis « Informations » (rendre l'enregistrement partiel sûr pour les photos et
  les valeurs du domaine), comme pour un partenaire.
- Un « Historique » des modifications d'une offre (aucune n'est gardée aujourd'hui).
- Un lien « Demandes » sur la page, vers les notifications filtrées (nouvelle capacité de l'app).

