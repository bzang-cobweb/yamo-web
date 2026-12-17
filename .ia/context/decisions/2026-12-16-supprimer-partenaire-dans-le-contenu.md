# `2026-12-16` — Page d'un partenaire : « Supprimer » dans le contenu

- **Type** : décision
- **Question posée** : « déplacer le lien supprimer partenaire du menu 3 petits points dans le menu du contenu » (humain,
  chat du 2026-12-16).
- **Décision** : sur la page d'un partenaire, « Supprimer » n'est plus dans le menu ⋮ (qui garde « Voir la page
  publique ») : c'est le dernier lien du contenu, en rouge, pour un administrateur, comme sur la page d'une offre ou d'un
  pack. Il ouvre « Supprimer le partenaire » dans un panneau à la hauteur de son contenu : son nom, ce qui disparaît, et
  « Supprimer » en rouge ; puis retour à « Mes partenaires ». La confirmation de l'app est remplacée par ce panneau.
- **Mécanisme** : `PartnerSpaceMenu` (lien `form` en `opens_in: sheet`, `destructive`), `PartnerDeleteForm`
  (`partner.delete`, règle `delete`, `DELETE /api/v1/partners/{partner}`) ; textes `member.remove_title` et
  `member.remove_text` à la place de `member.remove_confirm` (fr, en, de). Serveur seulement : les liens du contenu
  n'envoient pas de demande après confirmation, ils ouvrent un formulaire.
- **Remplace** : « Supprimer » dans le menu ⋮ (décisions 2026-12-05-page-partenaire-menu et
  2026-12-03-partenaire-supprimer, pour sa place).
- **Portée** : serveur seulement ; test `PartnerSpaceApiTest`.
- **Tranché par** : humain.
