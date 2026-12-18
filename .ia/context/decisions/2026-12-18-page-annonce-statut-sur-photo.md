# Page d'une annonce : le statut sur la photo, en haut à gauche

- **Date** : 2026-12-18
- **Statut** : active
- **Demande** : « Page annonce, déplacer la pastille statut dans l'image en haut à gauche ».

## Décision

L'en-tête de la page d'une annonce sert `image_tag` (son statut : Brouillon, Publiée, Archivée) à part de `tags` (publiée,
son affichage). L'app pose `image_tag` sur le carrousel, en haut à gauche (`STATUS_ON_IMAGE_LEFT`) ; sans photos, il
rejoint les autres pastilles, en tête.
