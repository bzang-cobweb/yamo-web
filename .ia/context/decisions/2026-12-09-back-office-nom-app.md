# `2026-12-09` — Dans « Messages », un compte du back-office porte le nom de l'app

Remplace : 2026-12-04-acteur-administrateur.md
Remplace en partie : 2026-12-05-fil-equipe-administrateur.md (le nom affiché ; les étapes de l'équipe restent signées par elle)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « remplacer le nom des messages utilisateur backoffice
  par le nom de l'app ».
- **Décision** : un message ou une étape écrits par un compte du back-office (super administrateur, accès au
  back-office), ou par l'équipe sans auteur enregistré, sont signés du nom de l'app (`config('app.name')`, « Stay »),
  initiale « S », sans photo ni page, dans le fil comme sur les cartes de « Messages » (« Stay : Partenaire accepté »).
- **Où** : `ActorData::administrator()` (Modules/Notification/app/Support/ActorData.php).
- **Motif** : pour le membre, c'est l'app qui lui répond, pas un rôle interne.
- **Portée** : l'app seulement. Le back-office garde « Administrateur » (table des abonnements) ; le badge de rôle
  « Administrateur » d'un membre de partenaire n'est pas concerné.
- **Corollaires** : la clé `notification::notification.administrator` ne sert plus qu'au back-office. Changer
  `APP_NAME` change la signature.
