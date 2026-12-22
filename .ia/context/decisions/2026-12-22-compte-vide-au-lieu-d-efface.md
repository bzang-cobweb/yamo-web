Remplace en partie : 2026-11-20-suppression-de-son-compte.md

# `2026-12-22` — Un compte supprimé est vidé après 30 jours, plus jamais effacé

- **Type** : décision
- **Question posée** : « et si on anonymisait juste les données à la suppression ? » (humain, chat du 2026-12-22) ; contrat
  `specs/2026-12-22-compte-vide-au-lieu-d-efface.md`, validé le même jour.
- **Décision** :
  - 30 jours après sa suppression, et jamais pendant un séjour en cours, un compte est vidé de ses données personnelles ; sa ligne
    reste en suppression douce, avec son nom d'utilisateur, affiché partout sans mention, ni photo ni lien.
  - Réservations, avis, signalements, messages, packs et achats restent. `addresses` et `offer_addresses` ne sont pas touchées ;
    les lignes `user_addresses` du compte restent,
    sans prénom, nom, genre ni indications (« il ne faut pas supprimer ses entrées », humain, même jour).
  - Un seul processus de suppression : par le membre comme par l'équipe, les réservations à venir sont annulées et l'autre membre
    prévenu. Aucune réservation n'empêche de supprimer son compte.
- **Motif** : l'effacement emportait les réservations des autres membres, les avis, les signalements et les achats.
- **Portée** : serveur seulement ; tâche `auth:purge-deleted-accounts`, back-office, conditions et confidentialité.
- **Corollaires** : ce n'est pas un anonymat complet (nom d'utilisateur, référence de paiement, adresse d'une annonce,
  adresses enregistrées dont le domicile) ; durée de
  conservation à confirmer par l'avocat. Le nom d'utilisateur n'est pas rendu.
- **Tranché par** : humain.
