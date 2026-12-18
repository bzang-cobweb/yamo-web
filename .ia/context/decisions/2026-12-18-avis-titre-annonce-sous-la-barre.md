# Panneaux d'avis : le titre de l'annonce sous la barre

- **Date** : 2026-12-18
- **Statut** : active
- **Tranché par** : demande de l'humain (v1), exécutée en mode nuit
- **Demande** : « Votre avis et avis du client déplacer le titre de l'annonce comme sous-titre du panel » ; « Formulaire
  donner votre avis et modifier votre avis, déplacer le titre de l'annonce dans le sous-titre du panel ».

## Décision

Tous les panneaux d'avis servent le titre de l'offre en `navigation_subtitle` (`ReviewPanel::navigationSubtitle`) :
« Donner / Modifier votre avis » (`offer.review`), « Votre avis », « Avis du client », « Avis du propriétaire »
(`offer.review.show`), « Laisser votre avis », « Inviter à donner un avis ». Il n'est plus dans le contenu : ni en titre,
ni sous la personne en tête (`ReviewPanel::personAvatar` ne garde que le séjour).

Étend 2026-12-17-avis-titre-offre-sous-la-barre à tous les panneaux d'avis.
