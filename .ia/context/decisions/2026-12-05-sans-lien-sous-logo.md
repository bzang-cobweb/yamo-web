Remplace en partie : 2026-12-05-page-partenaire-logo.md

# `2026-12-05` — Page d'un partenaire : plus de lien sous le logo

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « faut-il garder ajouter/modifier logo qui est sous le
  logo ? » ; avis : l'enlever, « Informations » a maintenant le lien « Logo » (décision 2026-12-05-etape-logo) ;
  réponse : « oui enlève-le ».
- **Ce qui est retenu** : l'en-tête de la page du partenaire ne sert plus `link` : plus de « Ajouter un logo » ni de
  « Modifier le logo » sous le logo ; le logo se change par « Informations » › « Logo ». L'icône d'image manquante reste
  quand il n'y a pas de logo (`image_placeholder`). La traduction `partner::partner.space.edit_logo` est retirée. L'app
  garde la capacité générique `header.link`, inutilisée.
- **Motif** : la même action deux fois sur la même page ; un en-tête plus simple.
- **Portée** : `PartnerSpaceMenu`, traductions, tests ; aucun changement de l'app.
- **Tranché par** : humain
