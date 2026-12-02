# `2026-12-02` — Page d'une demande : le récapitulatif en tête

- **Type** : décision
- **Complète** : 2026-12-02-avis-encadre-demande.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « 1,2,3,4 et 5 » parmi les pistes proposées (celle-ci :
  la 5 ; le changement de l'app était annoncé).
- **Ce qui est retenu** :
  - Serveur : un encadré `position: top` en tête de `boxes`, pour le membre et pour l'hôte : la pastille du statut,
    « Séjour du … au … » / « Visite le … », puis les voyageurs et le prix à l'unité (le même texte que la carte de
    « Mes réservations », `BookingItem`).
  - App : un encadré peut avoir `position` (`top` : avant la conversation ; sinon dessous) et `tag` (une pastille
    au-dessus du titre) ; `DetailBoxes` les place.
- **Motif** : l'essentiel sans ouvrir « Info ».
- **Portée** : web (`BookingThreadDetailsService`, `BookingThreadTest`) ; app (`DetailBoxes`, `NotificationDetailScreen`,
  types, test).
- **Tranché par** : l'humain (choix dans le chat) ; le contenu de l'encadré : décidé seul.
