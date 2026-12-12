# `2026-12-12` — Page d'une réservation : le client ou l'hôte ouvre sa page de membre dans un panneau

- **Type** : décision
- **Question posée** : « page réservation quand on clique sur client ou sur propriétaire, on ouvre la page profil (sans
  les biens) dans un panel avec hauteur adaptée », « mais faire appel au même composant », « mettre icon user si pas de
  photo », « comme titre du panel mettre client ou hôte » (humain, chat du 2026-12-12) ; changement de l'app accepté.
- **Décision** :
  - serveur : les blocs « Client » (chez l'hôte) et « Hôte » (chez le client) servent leur lien `/members/{id}` marqué
    `opens_in: 'sheet'` ;
  - app : un tel lien ouvre la page du membre dans un panneau à la hauteur de son contenu, titré du nom du bloc
    (« Client », « Hôte ») ; le même composant que la page du membre, sans ses biens ;
  - app : sans photo, l'icône d'utilisateur, plus les initiales, sur la page comme dans le panneau.
- **Portée** : `BookingSpaceMenu` ; app (dépôt mobile) — `MemberProfileView` (extrait de `MemberScreen`), `MemberSheet`,
  `ProfileMenuLinks`, tests.
- **Tranché par** : humain.
