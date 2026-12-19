# `2026-12-19` — Un profil caché s'ouvre quand même, avec le minimum

- **Type** : décision
- **Question posée** : « même si l'annonceur a choisi de cacher son profil ouvrir quand même le profil avec le minimum
  d'info ».
- **Ce qui est retenu** : `GET /api/v1/members/{id}` ne répond plus 404 quand la « Visibilité du profil » du membre le
  cache à ce compte (décision 2026-12-07-visibilite-du-profil) : il sert le profil minimal (`MemberProfile::minimal`) —
  son nom, sa photo publique, « Depuis », « Identifié » ; ni présentation, ni ville, ni pays, ni séjours, ni notes, ni
  biens. Le profil entier reste réservé à qui la visibilité l'admet. Un compte connecté reste exigé.
- **Portée** : web (`MemberController`, `MemberProfile`, route `v1.members.show` sans garde `viewMember`).
- **Corollaires** : les liens vers un membre ailleurs (ligne « Hôte » d'une réservation, auteurs d'un fil) gardent leur
  règle actuelle (lien seulement si visible) ; à aligner si on le souhaite.
- **Tranché par** : humain
