# `2026-12-19` — Une annonce non affichée aux autres n'apparaît dans aucune liste, sauf leurs favoris

- **Type** : règle
- **Question posée** : « dans ces 3 cas l'annonce ne doit jamais paraître dans aucune liste mais on peut prévisualiser
  sa page publique comme actuellement », puis « mais la liste des favoris et récemment consultés gardent ces annonces »
  (humain, chat du 2026-12-19). Les 3 cas : pas publiée ; d'un autre pays que celui du visiteur ; hors de sa période
  d'affichage (aucun pack, pack pas encore validé, pas commencé ou expiré).
- **Décision** : pour les autres, ces annonces ne sont dans aucune liste (accueil, recherche, vedettes, carrousels de
  l'accueil et de la page d'un membre, liste de ses biens) ; leur page publique reste ouvrable (une réservation, une
  discussion, un lien). Exception : les listes de favoris et « Récemment consultés » les gardent, hors période avec
  « Plus disponible » en gris, pour les retirer (décision 2026-12-03-offre-hors-periode-fiche). Le propriétaire les voit
  toujours dans « Mes annonces ».
- **Constat** : déjà le cas (`OfferBrowseListing::base()` et ses filtres sur `visibleToOthers()`) ; rien n'a été changé.
- **Tranché par** : humain.
