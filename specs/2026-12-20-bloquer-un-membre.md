# Contrat — Bloquer un membre

- **Demande** : « on garde dans confidentialité et ajoute le bouton bloquer dans le profil » (humain, chat du
  2026-12-20), après la comparaison avec Airbnb (bloquer depuis le profil, « Personnes bloquées » dans Confidentialité,
  une réservation en cours continue).
- **Validation** : validé par l'humain le 2026-12-20 (« Valider le contrat »).

## Ce que j'ai compris

Un membre peut en bloquer un autre depuis sa page, sans passer par un signalement. Le blocage est son choix ; il ne
prévient ni l'équipe ni le membre bloqué. Signaler et bloquer restent deux gestes distincts.

1. **Le lien « Bloquer »**, discret, en bas de la page d'un membre et de son panneau, à côté de « Signaler » ; jamais sur
   son propre profil. Il demande confirmation (« Bloquer <membre> ? » et ce que cela fait). Déjà bloqué : « Débloquer ».
2. **Ce que fait un blocage, dans les deux sens** (l'un a bloqué l'autre) :
   - leurs pages de membre : « Ce profil n'est plus disponible. », comme pour un compte suspendu ;
   - leurs annonces : retirées des listes de l'autre (accueil, recherche, carrousels, page du membre) ; la page d'une
     annonce montre « Plus disponible » à la place de « Réserver » ;
   - plus de nouvelle demande de réservation ni de nouvelle question sur une annonce entre eux ; plus de message dans
     leurs questions sur une annonce ;
   - **les réservations déjà faites continuent**, quel que soit leur état, et leur fil reste ouvert (comme Airbnb) ;
   - le membre bloqué n'est pas prévenu ; ce qu'il voit est ce que voit tout le monde d'un profil indisponible ; un
     envoi refusé dit « Ce membre n'est plus disponible. ».
3. **« Membres bloqués »** dans Profil › Confidentialité, sous « Mes signalements » : une ligne par membre, avec
   « Débloquer ». Absent tant qu'il n'a bloqué personne.
4. **Les partenaires** : deux membres qui administrent le même partenaire continuent à se voir dans son espace et son
   fil ; le blocage ne touche que leurs pages, annonces, demandes et questions.
5. **Au back-office** : la fiche d'un membre dit combien de membres il a bloqués et par combien il est bloqué (sans
   action) ; le détail d'un signalement dit si son auteur a aussi bloqué le membre.

## Ce qui change dans l'app (accord demandé)

La page d'un membre ne sait montrer qu'un lien servi en bas (« Signaler »). Il lui faut afficher **une liste de liens
servis** (« Signaler », « Bloquer »), chacun avec ce qu'il ouvre ; une capacité générique, réutilisable pour d'autres
liens, puis plus rien de fixé dans l'app. « Bloquer » ouvre un formulaire servi de confirmation, en panneau ; après
l'envoi, la page se recharge (`onDone`, déjà en place pour « Signaler »).

## Découpage prévu

1. Migration additive : table `member_blocks` (qui bloque, qui est bloqué, date, une ligne par paire).
2. `User::hasBlockingWith()` (dans un sens ou l'autre) et une portée pour les requêtes d'annonces ; formulaire
   `member.block` (confirmation, bloquer ou débloquer) et ses routes.
3. Le blocage appliqué : page de membre, listes et page d'annonce, demande de réservation, question sur une annonce.
4. « Membres bloqués » dans Confidentialité (liste servie, « Débloquer »).
5. App : liens servis en bas du profil (liste), « Bloquer » à côté de « Signaler ».
6. Back-office : les compteurs sur la fiche d'un membre, l'indication sur un signalement.
7. Textes fr, en, de ; tests web et app ; vérification sur MariaDB et dans l'app (captures).

## Critères de succès

- Après un blocage, aucun des deux ne voit plus le profil ni les annonces de l'autre, ni ne peut lui faire une demande ou
  lui poser une question ; leurs réservations existantes se poursuivent.
- « Débloquer », depuis la page du membre ou « Membres bloqués », rend tout comme avant.
- Le membre bloqué n'est pas prévenu.
- L'équipe n'a rien à faire ; elle voit les compteurs au back-office.
- Le super administrateur peut tout voir au back-office.
- Les tests des modules Auth, Offer, Conversation et de l'app passent.

## Questions ouvertes (défaut appliqué sans réponse)

- **Les favoris** de l'un contenant une annonce de l'autre : elle y reste, marquée « Plus disponible » (défaut), comme
  pour un compte suspendu.
- **Les avis** déjà laissés entre eux : ils restent (défaut) ; aucun nouvel avis ne se perd, ils sont liés aux
  réservations, qui continuent.
- **Bloquer depuis un signalement** : non (défaut) ; les deux gestes restent séparés, comme décidé.

## Ce que j'ai décidé seul

- **La page d'un membre bloqué**, pour celui qui a bloqué : le minimum (photo, nom, « Depuis », « Identifié »), « Vous
  avez bloqué ce membre. » et seulement « Débloquer » ; pour le membre bloqué, la page ne s'ouvre plus (404, « Ce profil
  n'est plus disponible. »), comme un compte suspendu.
- **Ouvert depuis une réservation entre eux** (`?booking=`), le panneau du membre reste normal, téléphone compris : la
  réservation continue.
- **Une seule règle pour les annonces** : la visibilité d'une annonce (`Offer::scopeVisibleToOthers()`,
  `isVisibleToOthers()`) écarte celles d'un membre en blocage avec le lecteur ; listes, carrousels, compteurs, favoris,
  fiche (« Plus disponible »), demande de réservation et nouvelle question suivent d'eux-mêmes. Le lecteur est le compte
  de la requête ; une tâche de fond n'en a pas.
- **Les routes** `POST`/`DELETE /api/v1/members/{membre}/block` sont gardées par la règle `block` (pas soi-même) ; bloquer
  deux fois ou débloquer un membre non bloqué est sans effet.
- **Le lien du bas « Signaler »** disparaît une fois le membre bloqué (il ne reste que « Débloquer ») ; « Mes
  signalements » garde le signalement.
- **App** : la page d'un membre affiche `links` (et `report` pour une réponse plus ancienne) ; chaque lien ouvre sa cible
  servie, et la page se recharge après un envoi.

## Ce qui a été fait

Migration `member_blocks` (appliquée en local) ; `MemberBlock` (dans un sens ou l'autre, mémoire de la requête) ;
formulaire `member.block` et routes ; règle sur la visibilité des annonces ; questions fermées entre membres en blocage
(`OfferQuestion::acceptsMessages`) ; page et panneau d'un membre (liens « Signaler » / « Bloquer », page minimale ou
404) ; « Membres bloqués » dans Confidentialité ; onglet « Membres bloqués » sur la fiche d'un membre au back-office et
« L'auteur a aussi bloqué ce membre » sur un signalement ; textes fr, en, de. App : liens servis en bas du profil. Tests :
`MemberBlockApiTest` (dans les deux sens, page minimale et 404, annonces et fiche, Membres bloqués, déblocage, questions
fermées, réservation qui continue), `MemberScreen.test` ; suite web entière (1338) et écran membre de l'app (14) verts.
Vérifié dans l'app : liens, confirmation, page après blocage, Membres bloqués (captures 10 à 13).

## Ce que je n'ai pas vérifié

- Le back-office à l'écran (certificat local).
- La demande de réservation refusée depuis l'app (testée par la règle de visibilité, pas par un envoi réel).

## Ce qui reste en suspens

- Rien.
