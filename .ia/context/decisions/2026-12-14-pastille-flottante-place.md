# `2026-12-14` — Une pastille flottante en haut à droite ne cache plus le texte de la carte

- **Type** : décision
- **Question posée** : « si le nom du membre est long il sera caché par la pastille administrateur » (humain, chat du
  2026-12-14).
- **Décision** : quand une carte a une pastille flottante en haut à droite (« Administrateur » sur un membre), sa
  largeur, mesurée à l'affichage, est réservée à droite du nom seulement : un long nom passe à la ligne avant elle au lieu
  d'être caché dessous ; la ligne dessous (« Depuis le … ») garde toute la largeur (réservée d'abord pour tout le texte,
  la date passait à la ligne : « remettre la pastille flottante », même chat).
- **Portée** : app — `ListItemCard`. Aucun changement serveur.
- **Tranché par** : session (correctif d'un défaut signalé par l'humain).
