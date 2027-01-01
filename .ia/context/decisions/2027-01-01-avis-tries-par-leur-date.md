# `2027-01-01` — Les avis sont triés par la date qu'ils affichent

- **Type** : décision
- **Demande de l'humain** : « Trier les avis par la date affichée ? », « Oui, corriger ».
- **Ce qui est retenu** : du plus récent au plus ancien, par la date où l'avis a été donné, dans les avis d'une annonce (sa fiche et sa liste) et ceux d'un membre.
- **Motif** : triés par dernière modification, un avis modifié passait devant un avis plus récent alors que sa carte affiche la date où il a été donné (2027-01-01-avis-meme-date-dans-le-panneau).
- **Corollaires** : un avis modifié ne repasse plus en tête (règle d'avant les avis à l'aveugle : un avis public ne se modifie plus) ; « Avis » d'un client ou d'un annonceur reste trié par séjour.
- **Portée** : `IsModeratedReview::scopeNewestFirst()`.
- **Tranché par** : l'humain.
