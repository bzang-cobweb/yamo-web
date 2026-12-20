# `2026-12-20` — Le nom d'un membre : 30 caractères au plus

- **Type** : décision
- **Question posée** : « quel est le nombre de caractères max du nom d'un membre ? » (255), puis « limiter à 30 caractère
  le nom d'un membre » (humain, chat du 2026-12-20).
- **Décision** : le nom d'un membre (son pseudonyme, `users.name`) a 30 caractères au plus (`User::NAME_MAX_LENGTH`) :
  « Nom d'utilisateur » et « Mes informations » dans l'app, la fiche du back-office, la commande de création de compte ;
  le nom tiré du prénom et du nom à l'inscription aussi, suffixe compris (la base raccourcie pour qu'il tienne).
- **Portée** : la colonne reste `varchar(255)` (pas de migration) ; prénom et nom de famille restent à 255. Aucun compte
  local ne dépassait 30 (le plus long : 19).
- **Tranché par** : humain.
