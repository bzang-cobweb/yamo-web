# Réserves d'app : espace entre les groupes de « Mon espace », images en galerie

- **Date** : 2026-12-18
- **Statut** : active — levée le 2026-12-18 avec l'accord de l'humain
- **Tranché par** : session de nuit, défaut d'escalade (rien changé côté app)
- **Demande** : « Augmenter l'espace entre espace client et espace annonceur, faire pareil entre espace annonceur et
  espace partenaire » ; « Page annonce / page réservation : afficher les images comme sur la page publique, avec vue
  galerie ».

## Constat

- L'espace avant un titre de groupe est fixé dans l'app (`ProfileMenuLinks`, `groupTitle: { marginTop: Spacing.two }`) :
  le serveur ne le sert pas.
- L'en-tête d'une page servie n'affiche qu'une image (`header.image`) ; la galerie n'existe que sur la fiche publique
  (`PhotoCarousel`, `PhotoGallery`).

## Options

1. Espace : `Spacing.four` dans l'app (recommandé, une ligne) ; ou un espacement servi par groupe.
2. Galerie : le serveur sert `header.photos` sur la page d'une annonce et d'une réservation ; l'app les montre avec les
   composants de la fiche (recommandé) ; ou rien.

## Décision (accord de l'humain du 2026-12-18)

- Espace : dans `ProfileMenuLinks`, un titre de groupe autre que le premier prend `marginTop: Spacing.four` ; le premier
  garde `Spacing.two`.
- Galerie : le serveur sert `header.photos` (taille du carrousel) et `header.gallery` (plein écran) sur la page d'une
  annonce et d'une réservation (`Offer::headerPhotos()`) ; l'app montre `PhotoCarousel` sur toute la largeur de l'en-tête,
  qui ouvre la galerie. `header.image` reste pour une app plus ancienne.
