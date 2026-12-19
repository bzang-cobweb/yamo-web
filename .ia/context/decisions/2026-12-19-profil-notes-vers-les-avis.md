# `2026-12-19` — Page de profil : chaque note mène à ses avis

- **Type** : décision
- **Question posée** : « dans la page profil ajouter un carousel comme annonces mais pour les avis », « le mettre avant
  annonces », puis « plutôt mettre un lien sur la note de chaque type ».
- **Ce qui est retenu** : pas de carrousel d'avis. Sur la page d'un membre, « Note comme client » et « Note comme
  annonceur » sont des liens : chacun ouvre, dans un panneau, la liste de ses avis de ce type, sa note en titre du
  contenu (« 4,8 (2) », « mettre un titre dans le contenu qui est la note »), sans recherche (« pas de recherche dans ces
  2 listes »), une carte par avis, son nom sous le titre :
  `offer.member.client_reviews` (les avis des annonceurs sur lui) et `offer.member.advertiser_reviews` (les avis des
  clients sur ses annonces, l'annonce notée sur chaque carte). Seulement les avis lisibles, et seulement si sa page est
  visible de ce compte. Les notes servent `list`, `filter`, `opens_in: sheet` (`link` pour une app plus ancienne).
- Les avis (« cards avis ajouter personne », « en tenant compte aussi de la confidentialité ville, pays,
  photo ») : comme « Avis sur vous », la personne en tête (sa photo selon « Afficher ma photo », sinon l'icône
  d'utilisateur), son nom et la date, sa ville, sa région et son pays seulement si elle l'autorise ; puis les étoiles et
  le commentaire en citation, sans cadre, un trait entre les avis (« garder un affichage comme avant sans bordures »).
- Les liens servis sur une ligne (profil, fiche) : la couleur seule, sans soulignement (« ne pas souligner les liens
  la couleur suffit »).
- **Portée** : web (`MemberProfile`, `MemberClientReviewListing`, `MemberAdvertiserReviewListing`), app (`MemberScreen` :
  une ligne du profil peut porter un lien servi, ouvert par l'ouvreur unique).
- **Tranché par** : humain
