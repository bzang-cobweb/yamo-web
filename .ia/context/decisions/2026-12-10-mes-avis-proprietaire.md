Remplacée en partie par : 2026-12-10-avis-par-role.md (une entrée par groupe)


# `2026-12-10` — « Mes avis » aussi pour le propriétaire ; « Client » et « Annonceur » au lieu de « Voyageur » et « Hôte »

Remplace en partie : 2026-12-10-mes-avis.md (les notes du propriétaire restaient sur la page de chaque offre),
2026-12-10-mon-espace-groupes.md (les titres « Voyageur », « Hôte »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « l'hôte donne aussi son avis, il le fait où ? le nom hôte
  n'est pas approprié vu qu'on n'a pas que les séjours qu'on offre » ; Claude a proposé les deux changements ; l'humain :
  « oui fais les deux ».
- **Décision** :
  - « Mes avis » couvre les deux rôles :
    - « À donner » : ses séjours où son avis est dû comme membre, et ceux de ses offres où sa note du membre est due
      (après l'avis du membre) — `ReviewsToGive::all` ;
    - « Donnés » : ses avis sur les logements et ses notes des membres (le membre noté sous le logement) ;
    - « Reçus » : les notes des propriétaires sur ses séjours et les avis des membres sur ses offres, à l'aveugle ; un
      avis de membre caché dit « Déjà donné : il s'affichera quand vous aurez donné le vôtre. », une note cachée « Déjà
      donnée : elle s'affichera… ».
    - Le nombre « N avis à donner » et le point de l'onglet comptent les deux rôles. Les listes passent par la
      réservation (`ListsMyReviewBookings`), qui montre l'avis selon le rôle du lecteur.
  - Les groupes de « Mon espace » : « Client » (Customer, Kunde) et « Annonceur » (Advertiser, Anbieter) ; « Partenaires »
    inchangé. Des mots valables pour toute offre (location, vente, visite).
- **Pas changé** (à revoir si l'humain le souhaite) : les autres « hôte », « voyageur », « propriétaire » des textes —
  le bloc « Hôte » de la page d'une réservation, « Avis du propriétaire », « Note comme voyageur / comme propriétaire »,
  « Adresse affichée au voyageur », « … aux hôtes et aux voyageurs » (nom d'utilisateur), « Le propriétaire vous
  répondra », les textes d'abonnement.
- **Portée** : web seulement.
- **Tranché par** : l'humain
