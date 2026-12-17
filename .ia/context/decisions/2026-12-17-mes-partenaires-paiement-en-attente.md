# `2026-12-17` — « Mes partenaires » : « Paiement en attente » sur la carte

- **Type** : décision
- **Question posée** : « ok affiche aussi ces pastilles dans les cards mes partenaires » (humain, chat du 2026-12-17),
  après l'explication des pastilles de la page d'un partenaire (son affichage et « Paiement en attente », ensemble pendant
  une prolongation ou avant un premier abonnement payé).
- **Décision** : sur la carte de « Mes partenaires », sous le nom, à côté de la pastille de son affichage (ou de sa
  validation tant qu'il n'est pas validé), « Paiement en attente » en orange quand un abonnement choisi attend son
  paiement, comme sur sa page. « Validé » reste absent de la carte (décision 2026-12-14-mes-partenaires-sans-valide).
- **Mécanisme** : `MyPartnerListing::item()`, `ListItem::secondTag()` (`second_tag`, déjà rendu par l'app à côté d'une
  pastille `bottom`) ; `pendingSubscriptions` déjà chargé avec la liste.
- **Portée** : serveur seulement ; test `MyPartnerApiTest`.
- **Tranché par** : humain.
