# Contrat — Compter les vues réellement vues

- **Demande** : « mais comment on peut savoir qu'il a été vu s'il est dans la zone du carousel pas visible? », puis
  « oui, compter ce qui est vraiment vu » et « mais ajouter apparition si dans le carousel de l'accueil » (humain, chat
  du 2026-12-20).
- **Validation** : validé par l'humain le 2026-12-20 (« Valider le contrat ») ; la recherche suit la même règle que les carrousels (« recherche meme chose que les vues des carousels »).

## Ce que j'ai compris

Aujourd'hui, le serveur compte une vue pour chaque carte qu'il **envoie** (carrousels des régions, bloc « À la une »,
carrousel des partenaires, pages de recherche des annonces et des partenaires). Une carte hors de l'écran, au bout d'un
carrousel que personne ne fait défiler, compte quand même. Les clics, eux, sont justes.

Désormais, une vue = la carte **est apparue à l'écran** :

1. **Dans les carrousels de l'accueil** (régions, « À la une », partenaires) : la carte compte quand elle apparaît, à
   l'ouverture de l'accueil pour les deux premières, puis quand le visiteur fait défiler le carrousel jusqu'à elle.
   C'est ma lecture de « ajouter apparition si dans le carousel de l'accueil ».
2. **Apparaître** = au moins la moitié de la carte à l'écran pendant une seconde (une carte qui passe en coup de
   défilement ne compte pas).
3. **Une fois par carte et par affichage de l'écran** : revenir et repartir dans le même carrousel ne recompte pas ;
   rouvrir l'accueil (ou le rafraîchir) recompte.
4. **Les mêmes compteurs qu'aujourd'hui** : `views` et, dans une zone de mise en avant, `featured_views` /
   `boosted_views` (annonces) et `home_views` (partenaires). Les règles ne changent pas : rien pour son propriétaire,
   rien hors de sa période d'affichage.
5. **Le serveur ne compte plus rien à l'envoi** de ces cartes.
6. Les clics ne changent pas. Les libellés « vues · clics » non plus.

## Découpage prévu

1. **Serveur** : une route `POST /views` (connecté ou non) qui reçoit `{ zone, ids[] }` (zone parmi `region`, `featured`,
   `boosted`, `partners_home`, `search`, `partners`) et compte avec `OfferCounterService::countViews` ou
   `PartnerService::countViews` ; ids limités (50 par appel), limiteur de débit par adresse, ids inconnus ou hors
   période ignorés.
2. **Serveur** : chaque liste ou carrousel concerné sert **où signaler** ses apparitions (`views: { url, zone }`), sans
   quoi l'app ne signale rien. Le comptage à l'envoi est retiré (`OfferBrowseListing`, `PartnerService::shown`,
   `PartnerListing`).
3. **App** (nouvelle capacité générique, accord nécessaire) : `onViewableItemsChanged` sur `OfferCarousel`/les
   carrousels de l'accueil, `PartnersStrip` et `List` ; mémoire des ids déjà signalés pour l'affichage en cours ; envoi
   groupé (toutes les 2 s environ, et au départ de l'écran) à l'adresse servie.
4. Tests serveur (route, règles, plus de comptage à l'envoi) et tests de l'app (seuils, une fois par affichage, envoi
   groupé).

## Critères de succès

- Ouvrir l'accueil sans faire défiler ne compte une vue qu'aux cartes visibles de chaque carrousel ; faire défiler
  compte les suivantes, une fois.
- Une carte vue une demi-seconde en défilant ne compte pas.
- Le propriétaire ne fait toujours rien compter ; une annonce hors période non plus.
- Les zones « À la une », « En vedette dans la région » et le carrousel des partenaires gardent leurs propres compteurs.
- Le serveur ne compte plus aucune vue en servant une liste.
- Une ancienne version de l'app (qui ne signale rien) ne compte plus de vues : accepté, l'app n'est pas déployée.
- Tests Offer, Partner, Subscription et ceux de l'app verts.

## Questions ouvertes (défaut appliqué sans réponse)

- **La recherche** (listes verticales des annonces et des partenaires) : même règle que les carrousels (défaut), pour
  qu'une « vue » veuille dire la même chose partout. Autre choix : ne changer que les carrousels de l'accueil.
- **Seuil** : moitié de la carte, une seconde (défaut, proche de la norme publicitaire).
- **Les chiffres déjà comptés** : gardés tels quels (défaut) ; ils ont été comptés à l'envoi.

## Ce que j'ai décidé seul

- Une seule route pour tout, la zone dit quels compteurs toucher : l'app n'a qu'un geste générique.
- **Un nouvel affichage de l'accueil** (retour sur l'onglet, rafraîchissement) recompte toutes ses cartes, même un tirage
  identique ; la page qui défile et ses carrousels forment la « fenêtre » : un carrousel plus bas ne compte qu'une fois
  arrivé à l'écran (au moins sa moitié).
- **Les annonces de « Mes logements » d'un autre membre** (`MemberOffersListing`, qui hérite de la recherche) signalent
  leurs cartes en zone `search`, comme avant où elles comptaient à l'envoi.
- **« Récemment consultés »** ne signale rien, comme avant (la fiche a déjà compté son clic).
- **Limiteur** : 120 signalements par minute par adresse ; ids inconnus, invisibles ou hors période ignorés.

## Ce qui a été fait

- Serveur : `POST /v1/offers/views` et `POST /v1/partners/views` (zone, ids ≤ 50) ; `OfferCounterService::seen`,
  `PartnerService::seen` ; adresse servie (`seen`) avec l'accueil (`featured_seen`, chaque carrousel), les partenaires
  (`meta.seen`) et toute liste (`Listing::seen()`, recherche et page « Partenaires ») ; plus aucun comptage à l'envoi.
  Tests : Offer, Partner, Subscription, Conversation, Auth, 926 verts.
- App : `SeenTracker` (une seconde, une fois par affichage, envoi groupé toutes les 2 s, 50 par envoi) et `useSeen`
  (fenêtre de la page qui défile, carrousels, grille « À la une », listes) ; branché sur l'accueil, le carrousel des
  partenaires et `List`. Tests de l'app : 784 verts (un échec, `AuthProvider.revoked`, appartient au chantier de
  suspension, en cours dans une autre session).
- Simulateur : à l'ouverture, seuls « À la une » et le premier carrousel sont signalés ; le carrousel des partenaires ne
  l'est qu'une fois descendu jusqu'à lui.

## Ce que je n'ai pas vérifié

- Les chiffres exacts dans le simulateur : le membre connecté possède la moitié des annonces et tous les partenaires
  locaux, qui ne comptent pas pour lui ; le détail des ids envoyés n'a été vérifié que par les tests.
- Android (un émulateur tournait aussi, il signale ; pas regardé à l'écran).
- La recherche et la page « Partenaires » dans le simulateur (couvertes par le test de `List`).

## Ce qui reste en suspens

- Rien.
