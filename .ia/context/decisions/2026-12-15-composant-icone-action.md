# `2026-12-15` — Un composant central pour toute icône actionnable

- **Type** : règle
- **Question posée** : après la croix qui ouvre « Retirer du pack » : « pas juste une croix, tout icone doit être
  capable de le faire maintenant », puis « il faut plutôt centraliser et faire un composant icon », puis « ajoutes
  cette skills » (humain, chat du 2026-12-15).
- **Décision** : toute icône que le serveur rend actionnable passe par un seul composant de l'app, `ActionIcon`
  (`src/shared/components/ActionIcon.tsx`), qui sait ouvrir un formulaire servi (en page ou en panneau), un écran, une
  liste, ou envoyer une requête, avec ou sans confirmation. Le serveur décrit l'action dans une forme commune (`form` +
  `record` + `opens_in`, `link`, `list` + `filter`, `method` + `endpoint` + `success` + `confirm`). Une icône n'a plus
  son propre `onPress`.
- **Motif** : chaque icône savait une partie des actions, différente selon l'écran ; une capacité ajoutée à l'une
  (ouvrir un formulaire) manquait aux autres.
- **Portée** : skill du projet `serveur-d-abord` (section « Une icône actionnable » et signal d'alerte). App :
  `ActionIcon` + `ActionHost` (ce que l'écran sait faire : panneau de formulaire, panneau de l'app, rechargement) +
  `deleteAction` (le retrait d'une carte en action servie) ; passés : la croix sur la photo et la croix de côté, la
  corbeille ou « Retirer », l'entrée « Retirer » du menu ⋮ d'une carte (`ListItemCard`, `ItemPicture`), l'icône de la
  barre d'une page à sous-menus (`bar_action`, qui accepte désormais toute la forme d'une action servie), le lien sous la
  recherche (`top_link`, par le même geste). Hôtes : la liste du profil (`ProfileListScreen`) et le calendrier d'une
  offre. Le geste commun (`useItemActions`) pose aussi les filtres d'un lien vers `/lists/…`.
- **Pas encore passés** : les compteurs des cartes (non touchables), le cœur, les étoiles, les onglets de section, le ⋮
  d'une notification, `view_link` / `title_link` (liens seuls), le lien d'en-tête et les entrées d'une page à
  sous-menus. À passer quand le serveur leur sert autre chose qu'un lien.
- **Corollaires** : changement côté app accordé par la demande (règle serveur d'abord) ; une icône qui ne sait pas
  tout est un défaut d'`ActionIcon`.
- **Tranché par** : humain.
