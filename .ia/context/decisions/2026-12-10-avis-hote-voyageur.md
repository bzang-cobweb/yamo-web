# `2026-12-10` — L'hôte qui note voit le voyageur en tête

Remplace (en partie) : 2026-12-10-avis-photo-et-regle.md (la photo de l'offre en tête, côté hôte)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « c'est normal que le formulaire du propriétaire pour
  laisser un avis affiche le logement et pas l'invité ? », puis « oui fais-le ».
- **Décision** : côté hôte, « Laisser votre avis », « Modifier votre avis » et la lecture de son avis figé ont en tête
  le voyageur noté : sa photo ronde (selon sa confidentialité), son nom, puis le titre de l'offre, le titre composé et
  le séjour d'un seul tenant, comme l'avis de l'autre partie (`ReviewPanel::personAvatar`). Pas de titre à part ; la
  barre (l'action) et la règle ne changent pas. Côté voyageur, qui note le logement, la photo de l'offre reste en tête.
  Les cartes « Avis à donner » de l'hôte suivent (l'humain : « les cards des avis à donner doivent aussi afficher
  l'invité + le logement », « pour les avis à donner du propriétaire ») : le voyageur en tête comme sur « Avis sur
  vous », puis le titre de l'offre, le titre composé et le séjour. Son bouton dit « Publier votre avis », comme celui du
  voyageur (au lieu de « Enregistrer »).
- **Motif** : l'hôte note une personne, pas son logement ; comme les plateformes de location.
- **Portée** : serveur seulement (`ReviewPanel`, `BookingReviewGuestForm`, `ReviewShowForm`, `MyReviewsListing`, textes
  `guest_review.save`).
- **Tranché par** : l'humain.
