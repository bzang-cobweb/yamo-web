# `2026-12-20` — Fiche d'une annonce plus disponible : « Plus disponible » à la place de « Réserver »

- **Remplace** (en partie) : `2026-12-03-offre-hors-periode-fiche.md` (le bloc « Disponibilité » en tête de la fiche).
- **Type** : décision
- **Question posée** : « ce bloc disponibilité n'est pas très visible », puis, à la proposition d'une pastille sur la photo
  (cachée en haut à gauche par le bouton retour) : « que penses-tu à la place du bouton réserver ? », « Oui, fais-le »
  (humain, chat du 2026-12-20).
- **Décision** :
  - Une annonce que les autres ne peuvent plus réserver (hors de sa période d'affichage, ou son auteur suspendu) montre,
    dans la barre du bas, à la place de « Réserver », un bouton gris, inactif, « Plus disponible ». Le prix reste à
    gauche.
  - Le bloc « Disponibilité » en tête de la fiche est retiré : la barre le dit.
  - Son auteur voit sa fiche comme avant.
  - Dans les favoris, la même pastille « Plus disponible » va sur la photo, en haut à gauche ; dans « Récemment
    consultés », où la croix occupe ce coin, sous la photo.
- **Motif** : la barre du bas est toujours visible et c'est là que le visiteur cherche l'action ; le coin haut gauche de
  la photo de la fiche est pris par le bouton retour.
- **Portée** : serveur (`OfferDetailResource` : champ `unavailable`, plus de section `availability` ;
  `WishlistOffersListing`) ; app (`OfferDetailScreen` : le bouton inactif de la barre), accordé par la demande.
- **Corollaires** : le texte `offer::offer.unavailable.text` n'est plus lu par la fiche.
- **Tranché par** : humain.
