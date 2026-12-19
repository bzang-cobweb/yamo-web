# `2026-12-19` — Le panneau d'un membre sans sa présentation

- **Type** : décision
- **Question posée** : « réservation page hote et client ne pas afficher la description du membre ». Les lignes « Hôte »
  et « Client » ouvrent le panneau du membre, qui reprenait sa fiche complète ; options : panneau seulement
  (recommandé), réservation seulement, partout.
- **Réponse de l'humain** : « Panneau seulement ».
- **Ce qui est retenu** : `GET /api/v1/members/{id}?panel=1` sert la fiche sans sa présentation (`description: null`) ;
  le panneau d'un membre de l'app (`MemberSheet` : page d'une réservation, fils de messages) la demande ainsi. La page
  complète d'un membre la garde.
- **Portée** : web (`MemberController`), app (`useMember(id, panel)`, `MemberSheet`) — changement d'app accepté par
  l'humain.
- **Tranché par** : humain
