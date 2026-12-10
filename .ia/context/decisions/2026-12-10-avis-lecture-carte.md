# `2026-12-10` — Un avis en lecture se lit comme une carte, titré de ce qu'il est

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « quel est le meilleur affichage pour l'avis de
  l'autre ? », puis « fais les deux » (la barre et le corps recommandés).
- **Décision** : le panneau de lecture d'un avis (`offer.review.show`), le sien figé comme celui de l'autre partie :
  - barre : ce que c'est, « Votre avis », « Avis du propriétaire » (chez le voyageur) ou « Avis du membre » (chez
    l'hôte), comme le bloc de la page de la réservation ; aussi le libellé des cartes de « Avis sur vous » ;
  - en tête : la photo de l'offre, son titre et le séjour (le sien) ; l'auteur, photo ronde et nom, puis le titre de
    l'offre et le séjour (celui de l'autre ; l'humain : « on perd l'information de l'offre ») ;
  - corps : plus de champs « Note », « Donné le », « Commentaire » ; les étoiles, la note entre parenthèses et la date
    sur une ligne, puis le texte en entier, en italique, comme une carte d'avis.
- **Motif** : un avis se lit, il ne se remplit pas ; comme les plateformes de location.
- **Portée** : paquet de formulaires : `Form::review()`, servi en `review` ; serveur : `ReviewShowForm`,
  `MyReviewsListing` ; app, demandé par l'humain : le bloc `FormReview`, dessiné sous l'en-tête par `DynamicForm`.
- **Tranché par** : l'humain.
