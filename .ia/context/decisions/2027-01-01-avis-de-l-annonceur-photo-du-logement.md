# `2027-01-01` — « Avis de l'annonceur » : la photo du logement, plus l'annonceur

- **Type** : décision
- **Demande de l'humain** : « dans avis de l'annonceur, est-ce qu'on a besoin de ses informations ? », puis « Oui, remplacer » ; « du coup le nom de l'annonceur dans les formulaires de signalement ? », puis « Oui, aligner ».
- **Ce qui est retenu** : le client qui lit l'avis de l'annonceur voit en tête la photo du logement, comme dans « Votre avis ». Plus de photo, nom, note ni ancienneté de l'annonceur.
- **Motif** : le titre du panneau dit qui a écrit, et la page de la réservation a son bloc « Annonceur ».
- **Corollaires** : dans l'autre sens rien ne change : l'annonceur qui lit « Avis du client » voit toujours le client. Revient, pour le client seulement, sur l'auteur en tête d'un avis reçu (2026-12-10-avis-lecture-carte).
- **Signalement** : « Voir l'avis », depuis le fil, montre la même photo à ce client. Les formulaires « Signaler un avis », « une réponse » et « Mon signalement » gardent le nom de l'auteur en sous-titre : on signale le texte de quelqu'un.
- **Portée** : `ReviewShowForm::avatar()`, `ReviewReadForm::avatar()`.
- **Tranché par** : l'humain.
