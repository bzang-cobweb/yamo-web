# `2026-12-06` — « Mes offres » : la flèche de tout onglet ramène à « Mon espace »

Remplace : 2026-12-05-retour-onglet-mes-offres.md

- **Type** : décision
- **Question posée** : « mes offres -> réservations -> retour annuler le changement et garder le retour vers mon espace. est-ce une bonne idée ? » ; avis donné (les onglets d'une barre du bas sont des pairs, la flèche remonte au parent, la barre reste là pour changer d'onglet), puis « Oui, annule-le ».
- **Ce qui est retenu** : sur la barre du bas d'une liste (« Mes offres », Calendrier, Notifications), la flèche de l'en-tête ferme l'écran (`router.back()`), vers « Mon espace », depuis n'importe quel onglet. Le retour vers l'onglet « Mes offres » est retiré.
- **Motif** : demande de l'humain ; convention des plateformes (pas de retour d'un onglet à un autre), même geste sur tous les onglets.
- **Portée** : app `ListSection` ; il faut une nouvelle version de l'app. Rien côté serveur.
- **Corollaires** : `ListSection.test.tsx` (la flèche d'un autre onglet appelle `router.back()`).
- **Tranché par** : humain, 2026-12-06
