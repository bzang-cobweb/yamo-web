# `2026-12-03` — Les liens des actions d'une carte suivent la règle `APP_LINK`

- **Type** : décision
- **Complète** : 2026-12-03-calendrier-prochain-jour-a-traiter.md
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « pourquoi le calendrier de studio meublé à akwa ne
  s'ouvre pas » ; constat : le serveur sert `/offers/{id}/calendar?day=…` dans le menu ⋮ des cartes de « Mes offres »,
  et l'app n'ouvre une action de carte que si son lien passe `ITEM_LINK` (`/xxx/12` ou `/xxx/12/yyy`, sans paramètre) :
  le menu se fermait sans rien ouvrir pour les offres qui ont une demande en attente. Les liens du calendrier
  (`OFFER_LINK`) et des notifications (`APP_LINK`) acceptaient déjà `?day=`. Proposition : contrôler les actions des
  cartes avec `APP_LINK` (un chemin de l'app, au plus un paramètre simple) plutôt qu'écrire une règle de plus ;
  réponse : « Oui, fais-le avec APP_LINK ».
- **Ce qui est retenu** : dans `useItemActions`, un lien d'action est ouvert s'il passe `APP_LINK`
  (`features/notification/components/NotificationText.tsx`) ; un lien hors de l'app reste ignoré. `ITEM_LINK` reste la
  règle du toucher d'une carte (`item.link`) et des actions du menu du haut (`ProfileListScreen.pressHeaderAction`),
  non concernés.
- **Motif** : rendre au serveur la main sur le jour d'ouverture du calendrier ; une seule règle pour les liens servis.
- **Portée** : app (`useItemActions.ts`, `ProfileListScreen.test.tsx`). Redéploiement de l'app nécessaire : une app
  plus ancienne ignore toujours « Calendrier » pour une offre qui a une demande en attente.
- **Tranché par** : l'humain (accord dans le chat).
