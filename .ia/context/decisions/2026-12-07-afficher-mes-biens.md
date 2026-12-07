# `2026-12-07` — « Afficher mes biens » : un carrousel sur la page d'un membre, la flèche ouvre tous ses biens

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 :
  - « visibilité ajouter afficher mes biens » ;
  - puis, sur la proposition d'une liste servie et d'un changement de l'app : « Oui, applique-les et faire un
    carousel comme à l'accueil avec 10 biens d'un membre. si plus on ajoute la flèche et on ouvre une page avec la
    liste de tous ses biens ».
- **Ce qui est retenu** :
  - **L'interrupteur.** « Visibilité » sert « Afficher mes biens » (`show_offers`, oui par défaut) après « Afficher ma
    description ». Son aide : « Vos biens publiés, sur votre profil. » Les textes existent en fr, en et de.
  - **La page d'un membre** (`GET /members/{id}`) sert `offers` : `{title: « Ses biens », link, items}`.
    - Les items sont ses 10 biens visibles des autres les plus récents, en cartes comme l'accueil.
    - `link` vaut `/members/{id}/offers` s'il en a plus de 10, sinon `null`.
    - `offers` vaut `null` sans bien à montrer, interrupteur coupé, ou si le lecteur ne peut pas voir la page.
  - **La liste servie `offer.member`** (`MemberOffersListing`, sur la base de `OfferBrowseListing`) : tous ses biens
    visibles, les plus récents d'abord. Le membre y est un filtre caché (`member`), et son titre est « Biens de
    <nom affiché> ». Elle n'a ni recherche, ni filtres, ni vedettes. Elle est vide si l'interrupteur est coupé ou si le
    lecteur ne peut pas voir la page.
  - **App** (accord de l'humain : changement de l'app présenté et accepté) :
    - **`OfferCarousel`** : le carrousel de l'accueil devient un composant (titre, flèche vers un écran servi, cartes
      deux à l'écran). « Récemment consultés » et la page d'un membre s'en servent.
    - **`MemberScreen`** affiche `offers` sous les informations.
    - **La route `/members/[id]/offers`** ouvre la liste servie, le membre en filtre caché.
      - Le code de `WishlistScreen` devient le générique `PinnedFilterListScreen`, que les deux routes utilisent.
      - `members/[id].tsx` devient `members/[id]/index.tsx`.
- **Motif** : la demande.
- **Décidé seul** :
  - Seuls les biens que les autres voient dans les listes s'y affichent (publiés, dans leur période d'affichage, du
    pays courant).
  - La liste entière : une carte par ligne, comme la recherche.
  - Pas de vue comptée sur la page d'un membre ; la liste entière en compte, comme la recherche.
  - Les interrupteurs (photo, description, biens) s'appliquent à tous ceux qui ouvrent la page, échanges compris :
    « Seulement mes échanges » dit qui ouvre la page, les interrupteurs ce qu'elle montre (question posée en cours
    de travail, réponse proposée à l'humain).
  - Correctif de lint au passage : la ref du filtre caché se met à jour dans un effet, plus pendant le rendu.
- **Portée** :
  - Web : `PrivacySettings`, `ProfileVisibilityForm`, `MemberOffersListing`, `OfferBrowseListing`, `MemberProfile`,
    `MemberController`, textes.
  - App : `OfferCarousel`, `HomeScreen`, `MemberScreen`, `PinnedFilterListScreen`, `WishlistScreen`, routes,
    `_layout`.
- **Tranché par** : l'humain (demande et accord sur le changement de l'app)
