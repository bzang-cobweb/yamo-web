Remplacée en partie par : 2026-12-05-carte-partenaire-sans-supprimer.md

# `2026-12-03` — « Mes partenaires » : « Supprimer », avec une confirmation claire

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « que fait le lien retirer cards mes partenaires ? » ;
  réponse : il supprime définitivement le partenaire (`MyPartnerController::destroy`, sans corbeille), pour tous ses
  membres, et « Retirer » peut se lire « je me retire » ; puis : « remplacer Retirer par Supprimer avec un message
  clair ».
- **Ce qui est retenu** : l'entrée du menu ⋮ d'une carte de « Mes partenaires » (administrateur seulement) s'appelle
  « Supprimer » ; sa confirmation : « Supprimer définitivement ce partenaire ? Sa page, ses statistiques et ses membres
  disparaîtront pour tout le monde. Impossible de revenir en arrière. » ; après : « Partenaire supprimé. » (fr/en/de,
  clés `partner::partner.member.remove*` inchangées). Le comportement ne change pas.
- **Motif** : le libellé trompait sur une action irréversible.
- **Portée** : web (textes `partner`, commentaire de `MyPartnerListing`, `MyPartnerApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat) ; la formulation : décidée seule.
