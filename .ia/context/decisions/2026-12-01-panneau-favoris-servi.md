Remplace en partie : 2026-11-27-listes-de-favoris.md (le panneau du cœur servi par `GET /offers/{offer}/favorite`,
dessiné par l'app)

# `2026-12-01` — « Enregistrer dans une liste » : une liste servie, son pied de page et son formulaire

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « dans la page enregistrer dans une liste, le bouton
  créer une liste doit être servi par la liste ainsi que le formulaire qu'il ouvre », avec la règle « la grande partie
  de l'application doit être managée côté serveur » (règle `serveur-d-abord`). Situation présentée (quatre capacités
  génériques manquantes dans l'app) ; réponse : « Oui, les quatre ».
- **Ce qui est retenu** :
  - Le panneau du cœur vide affiche la liste servie `offer.wishlist-picker`, l'offre en filtre caché : ses listes
    nommées, chacune avec son nombre de logements et sa photo. Toucher une liste y range l'offre
    (`PUT /v1/offers/{offer}/wishlists/{wishlist}`), puis le panneau se ferme et le cœur se remplit.
  - Son pied de page « Créer une liste » ouvre, dans le même panneau, le formulaire servi `offer.wishlist.create` (le
    nom) ; la flèche revient à la liste. Envoyé (`PUT /v1/offers/{offer}/favorite`, `name`), le panneau se ferme.
  - Le cœur reçoit du serveur la liste à ouvrir et son filtre (`favorite.list`, `favorite.filter`).
  - Quatre capacités génériques de l'app : une liste servie dans un panneau (`ListSheet`) ; le formulaire du pied de
    page (ou de création) ouvert dans ce panneau, avec retour ; le toucher d'une carte qui exécute une action servie
    (`tap`) ; la suite d'envoi `close` (fermer le panneau, avec le message). Le pied de page peut porter un
    enregistrement (`footer.record`).
  - Retirés : `GET /v1/offers/{offer}/favorite` (le panneau), le champ `wishlist` de `PUT …/favorite`, et
    `WishlistPicker` dans l'app.
- **Motif** : la demande ; servir l'écran pour ne pas redéployer l'app à chaque changement.
- **Portée** : web (`packages/form` : `SuccessAction::CLOSE`, `ListItem::tap`, `Listing::footer` `record` ; module
  Offer : liste, formulaire, route, contrôleur, payload du cœur, textes) ; app (liste dans un panneau, suite `close`,
  toucher de carte, cœur).
- **Tranché par** : l'humain (choix dans le chat)
