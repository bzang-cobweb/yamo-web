Remplacée en partie par : 2026-12-05-page-offre.md
# `2026-12-04` — La fiche d'une offre : même barre du bas et pas de statut, propriétaire compris ; « Voir » et « Retirer » sur la carte

- **Type** : décision
- **Remplace** : 2026-11-19-fiche-bouton-modifier.md, 2026-11-22-retirer-depuis-la-fiche.md ; en partie
  2026-11-21-statut-a-la-place-du-coeur.md (pour la fiche seulement)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « dans cards mes offres ajouter un lien voir qui permet de
  voir la page publique du détail d'une offre », puis « enlever toutes les contraintes liées au propriétaire dans
  l'affichage de la page de détail d'une offre », précisé : « ça concerne seulement les liens dans le footer » et « et le
  statut à ne plus afficher ».
- **Ce qui est retenu** : sur la fiche, son propriétaire a la même barre du bas que les autres (le prix et « Réserver »
  ou « Demander une visite », plus de « Modifier » ni de « Retirer ») et plus de pastille de statut. Le reste ne change
  pas pour lui : il voit son adresse même masquée, sa fiche hors période sans le bloc « Plus disponible », pas de
  « Envoyer un message » ni de cœur. Sur la carte de « Mes offres » : « Voir » en tête du menu (sa fiche) et « Retirer »
  revient (avec sa confirmation).
- **Motif** : la demande ; la fiche montre l'offre telle que les autres la voient, la gestion est sur la carte.
- **Portée** : web : `OfferDetailResource` (`status`, `edit`, `delete` toujours `null`, `booking` sans exception pour
  l'auteur), `OfferListing` ; tests. Rien dans l'app.
- **Corollaires** : le propriétaire peut ouvrir « Réserver » sur sa propre offre : l'envoi suit les règles des demandes.
- **Tranché par** : l'humain (demande dans le chat).
