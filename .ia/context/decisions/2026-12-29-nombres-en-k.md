# `2026-12-29` — Les grands nombres d'avis, de vues et de clics en K

- **Type** : décision
- **Demande de l'humain** : « le nombre d'avis, de vues, de clics doit s'afficher en K quand le nombre est trop grand », puis « pareil pour les favoris ».
- **Décision** : dans l'app, dès 1 000 : « 1,2 K », « 15,3 K », « 124 K », puis « 3,4 M ». Arrondi vers le bas : 1 999 donne « 1,9 K ». Les favoris d'une
  annonce, le nombre d'annonces des listes de favoris et les apparitions suivent la même règle.
- **Portée** : `Bza\Form\Support\ShortCount`, seul endroit du format ; servi `count_text` à côté du nombre exact, que l'app affiche tel quel. Les
  lecteurs d'écran gardent le nombre exact, sauf dans un texte rédigé. Le back-office garde les nombres entiers, pour trier et vérifier.
- **Tranché par** : l'humain pour la demande ; le seuil, l'arrondi, les apparitions et le back-office par la session.
