Remplace en partie : 2026-11-26-partenaire-en-ligne.md, 2026-12-03-statut-en-ligne-jusqu-au.md, 2026-12-03-mes-offres-periode-affichage.md

# `2026-12-05` — Deux pastilles sur les cartes : le statut, puis l'affichage

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « afficher les 2 statuts sur les cards mais le statut
  abonnement dans abonnement » ; réponse à la proposition : « Oui, fais-le ».
- **Ce qui est retenu** :
  - `ListItem::secondTag()` sert `second_tag` (`label`, `tone`, ou `null`), affichée par l'app dans la ligne des
    pastilles, après `tag` ;
  - carte de « Mes offres » : `tag` = le statut seul (« Brouillon », « Publiée », « Archivée », sur la photo) ; publiée,
    `second_tag` = l'affichage : « Affichée jusqu'au … » ou « Affichée, expire dans N jours » (vert), « Affichée à
    partir du … », « Expirée le … », « Pas affichée » (gris) ;
  - carte de « Mes partenaires » : `tag` = la validation (« En validation », « Validé », « Refusé ») ; validé,
    `second_tag` = « Affiché jusqu'au … », « Affiché, expire … », « Affiché à partir du … », « Expiré le … », « Pas
    affiché » ;
  - le statut publié d'un partenaire s'appelle « Validé » partout (pastille d'une notification, filtre, back-office) ;
  - la note du formulaire « Prolonger » : « Affichée jusqu'au … » (offre), « Affiché jusqu'au … » (partenaire) ; la
    page « Abonnement » montre la pastille d'affichage, et le statut de l'abonnement reste dans son fil.
  - `Offer::statusTagUntil()` est remplacé par `statusTag()` et `displayTag()` ; `Partner::statusTagUntil()` (sous le
    titre de son fil) = `displayTag()` s'il est validé, sinon `statusTag()`.
- **Motif** : ne plus mélanger sur une seule pastille la validation et l'affichage, qui dépend de l'abonnement
  (décision 2026-12-05-sans-abonnement-gratuit).
- **Portée** : `ListItem`, `Offer`, `Partner`, `OfferListing`, `MyPartnerListing`, traductions ; app : `ListItemCard`,
  type `second_tag`.
- **Tranché par** : humain
