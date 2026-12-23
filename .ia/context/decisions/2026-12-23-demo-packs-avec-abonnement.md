# `2026-12-23` — Les packs de démonstration ont leur abonnement

- **Type** : décision
- **Question posée** : un pack « Démo » n'avait ni « Paiement » ni « Messages » : le script le créait sans abonnement.
- **Réponse de l'humain** : « Corriger la démo » (chat du 2026-12-23).
- **Ce qui est retenu** : `DemoSeeder` enregistre un abonnement validé avec chaque pack « Démo » et « À la une », au prix de sa
  formule (gratuit, un mois, sans formule dans le pays), et ses deux étapes dans le fil, déjà lues, sans prévenir personne. Un
  pack « Démo » qui repart à son terme reçoit un nouvel abonnement.
- **Motif** : la démonstration montre ce que voit un vrai membre.
- **Portée** : développement seulement.
- **Tranché par** : humain.
