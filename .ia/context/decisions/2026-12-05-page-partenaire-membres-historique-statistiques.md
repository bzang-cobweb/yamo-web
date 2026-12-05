Remplacée en partie par : 2026-12-05-membres-panneau.md

# `2026-12-05` — Page d'un partenaire : « Membres » en liste, « Historique », « Statistiques »

- **Type** : décision
- **Complète** : 2026-12-05-page-partenaire.md, 2026-11-27-membre-administrateur.md, 2026-11-27-membre-retirer.md
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « ajouter les liens membres, historiques et statistiques
  sur la première page » ; puis « transformer les membres en list » et « reprendre l'historique qui est dans la
  notification type partenaire lien historique ».
- **Ce qui est retenu** :
  - **Membres** : une liste servie, `partner.members` (`PartnerMembersListing`), le partenaire en champ caché
    (`partner`) ; pour ses comptes rattachés seulement (aucun membre sinon). Une carte par compte : photo, nom,
    « Administrateur » en pastille, elle ouvre sa page ; les administrateurs d'abord, puis par nom ; recherche. Pour un
    administrateur, sur les autres comptes : « Faire administrateur » ou « Retirer l'administrateur »
    (`POST`/`DELETE /v1/partners/{p}/members/{u}/admin`, sans corps, règle `manageMembers`) et « Retirer du groupe »
    après confirmation. Le lien de la page : le nombre de membres en deuxième ligne.
  - **Historique** : la même chose que l'entrée « Historique » du menu ⋮ de son fil (sa dernière modification : quand,
    par qui, chaque champ avant et après), maintenant dans `PartnerChangeLines`, partagé ; sous-page `partner.{id}.history`
    (une ligne par information, « Modifié par » ouvre la page du compte) ; deuxième ligne du lien : la date de la
    dernière modification, sinon « Aucune modification enregistrée. ».
  - **Statistiques** : sous-page `partner.{id}.stats`, ses vues et ses clics ; deuxième ligne du lien : « 63 vues · 4
    clics ».
  - Ordre des liens : Informations, Membres, Validation, Abonnement, Historique, Statistiques.
  - App : un lien de menu sert aussi `filter` avec `list` (posé avant d'ouvrir la liste) ; une ligne `info` se montre
    sans s'ouvrir (pas de chevron) ; un lien sans cible connue reste ignoré.
- **Portée** : `PartnerSpaceMenu`, `PartnerMembersListing`, `PartnerChangeLines`, `AddPartnerToNotificationThread`,
  `PartnerMemberController`, routes, traductions, tests ; app : `ProfileMenuLinks`, `ProfileMenuLink`, types (même
  version que 2026-12-05-page-partenaire).
- **Tranché par** : humain
