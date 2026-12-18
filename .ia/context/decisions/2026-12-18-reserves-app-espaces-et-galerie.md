# Réserves d'app : espace entre les groupes de « Mon espace », images en galerie

- **Date** : 2026-12-18
- **Statut** : bloquée — attend l'accord de l'humain (changement d'app)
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

## Défaut appliqué

Rien n'est changé côté app ; à reprendre avec l'accord de l'humain.
