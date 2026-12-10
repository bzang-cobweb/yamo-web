Remplacée (en partie) par : 2026-12-10-avis-hote-voyageur.md

# `2026-12-10` — Le panneau de son avis : la photo, le titre de l'offre, l'hôte dans la barre, la règle

Remplace (en partie) : 2026-12-10-avis-panneau-reservation.md (l'offre dans la barre ; « Donner / Modifier votre avis »
en titre)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10, après la comparaison avec les autres plateformes :
  « oui fais la photo et la ligne sur la règle », « Mettre le titre de l'offre comme titre du formulaire et le nom
  de l'hôte comme titre du panel », « taille titre formulaire comme titre de page », « enlever la règle sur un avis
  qu'on ne peut plus modifier », le titre du panneau : « L'action (Donner / Modifier) », « faire de la photo pas un
  cercle mais rectangle avec coin arrondi », « la page réservation doit avoir le même style et doit afficher la photo
  comme dans les avis », « il ne faut pas changer le titre dans les formulaires avis ».
- **Décision** : le panneau de son avis (donner, modifier, lire une fois figé), depuis « Avis » comme depuis la page de
  la réservation :
  - barre : l'action, « Donner votre avis » (« Laisser votre avis » pour l'hôte), « Modifier votre avis », « Votre
    avis » en lecture (`ReviewPanel::panelTitle`, aussi le libellé des cartes de « Avis ») — choix de l'humain contre
    le nom de l'hôte ;
  - en tête, la photo de l'offre, seule, en rectangle aux coins arrondis (160 × 107, rayon 8) ;
  - titre : le titre de l'offre (18, gras) ; sous-titre : le séjour et ses dates ;
  - une ligne en gris, la règle, tant que l'avis se modifie : à la création « Vous pourrez le modifier pendant N jours,
    tant que le propriétaire n'a pas donné le sien » ; ensuite « Modifiable jusqu'au <date>, … » ; côté hôte « Une fois
    envoyé, il ne se modifie plus : les deux avis sont figés » ; figé, pas de ligne.
  Les pages s'alignent sur ces panneaux : le titre de l'en-tête de toutes les pages servies et le nom sous la photo des
  formulaires passent en 18, gras ; la page de la réservation montre la photo de l'offre en rectangle aux coins
  arrondis (`image_shape: rounded`).
- **Motif** : comme les plateformes de location (le logement et les dates en tête, la règle visible).
- **Portée** : serveur (`ReviewPanel`, les trois formulaires d'avis, `MyReviewsListing`, l'en-tête de la page de la
  réservation) ; dans le paquet de formulaires, un titre vide est servi `null`. Dans l'app, demandé par l'humain :
  `FormAvatarHeader` (forme `rounded`, pas de nom vide, nom en 18 gras) et l'en-tête des pages servies
  (`ProfileSubMenuScreen` : titre en 18 gras, `image_shape`).
- **Corollaires** : le panneau d'un avis reçu (« Avis sur vous ») garde l'auteur en tête et l'offre dans la barre.
- **Tranché par** : l'humain.
