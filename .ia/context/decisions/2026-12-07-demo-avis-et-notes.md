# `2026-12-07` — Démo : avis, notes et invitations, pour Awa Ngono comme voyageuse et comme propriétaire

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « ajouter des reviews et leurs notifications (pour
  utilisateur awa ngono aussi en tant que membre et en tant que propriétaire) ».
- **Ce qui est retenu** (`DemoSeeder::reviewInvitations()`, rejoué par `booking:reset`) :
  - **Comme voyageuse** :
    - son séjour à Bastos (décision 2026-12-02-demo-sejour-termine) reçoit ses deux invitations. Elle est invitée à
      donner son avis, le propriétaire (visiteur 2) à la noter ;
    - un séjour plus ancien (jours -60 à -57) au « Studio meublé à Bonanjo » du visiteur 1 : il l'a notée 4,8 avec un
      commentaire, et elle a donné son avis (5). Sa page montre « Note comme voyageur : 4,8 (1) ».
  - **Comme propriétaire**, sur son premier logement meublé publié :
    - un séjour récent du visiteur 3 (jours -6 à -3). Elle est invitée à le noter : la carte apparaît dans l'entrée
      « Avis » de la page de l'offre. Le visiteur est invité à donner son avis ;
    - un séjour plus ancien du visiteur 2 (jours -40 à -36), qu'elle a noté 4,5 (« Ponctuel et soigneux. »). Sa page
      montre « Note comme voyageur : 4,5 (1) ».
  - **`booking:reset`** supprime aussi les invitations à noter le membre. Les notes partent avec leurs demandes.
- **Motif** : la demande.
- **Décidé seul** :
  - Trois séjours de plus : la démo passe à 33 demandes.
  - Les séjours terminés sont posés au statut « Terminée ».
  - **Son avis sur Bastos**, s'il en a donné un en essayant la démo, est retiré à chaque `booking:reset`. Il est donc de
    nouveau invité à donner son avis : remarque de l'humain, « awa ngono ne voit aucune notification pour noter son
    séjour ».
- **Portée** : web (`DemoSeeder`, `ResetBookingsCommand`, `ResetBookingsCommandTest`). Rien dans l'app.
- **Tranché par** : l'humain (demande) ; session (détails ci-dessus)
