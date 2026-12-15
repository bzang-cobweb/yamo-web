# `2026-12-15` — Page d'une offre : le lien « Pack » ouvre « Choisir un pack » ou « Tarifs »

- **Type** : décision
- **Question posée** : « page offre lien pack : si il y a au moins 1 pack avec de la place : proposer le formulaire qui
  permet de cocher un pack (pack actuel coché si l'offre est déjà dans un pack). si non choix depuis tarifs » (humain,
  chat du 2026-12-15).
- **Décision** :
  - Le lien « Pack » de la page d'une offre (sa deuxième ligne : « Dans aucun pack », ou son affichage et ses places)
    ouvre « Choisir un pack » dans un panneau quand un pack du compte, en cours, a une place libre (hors le sien) ;
    sinon « Tarifs ». Il ne mène plus à la page du pack.
  - Dans « Choisir un pack », son pack actuel vient en premier, coché ; puis les packs avec une place. Renvoyer son pack
    ne change rien ; en cocher un autre l'y fait passer, aux dates de ce pack, sa place dans l'ancien libérée.
  - Le bouton du bas « Choisir un pack » reste réservé aux offres hors pack.
  - « Choisir un pack » (`extend`) est permis à une offre déjà dans un pack.
- **Motif** : la demande.
- **Portée** : serveur seulement — `OfferSpaceMenu`, `OfferPolicy::extend`, `SubscriptionService` (`packsFor` sans son
  pack, `packChoicesFor`, `join`), `SubscriptionExtendForm` (pack actuel en `default`), tests `PackPurchaseTest` et
  `OfferSpaceApiTest`.
- **Tranché par** : humain ; dans un pack sans autre pack libre, « Tarifs », confirmé (« Oui, Tarifs »).
