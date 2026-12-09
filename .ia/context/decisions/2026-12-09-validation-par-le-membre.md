# `2026-12-09` — Un partenaire en validation : l'étape est la demande de son premier membre

Remplace (en partie) : 2026-12-05-fil-equipe-administrateur.md (l'étape d'ouverture d'un partenaire en validation)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « pourquoi on a administrateur pour partenaire en
  validation ? normalement c'est le 1er membre du groupe qui initie cette demande à la création du partenaire », puis
  « Yes, fix it ».
- **Constat** : un partenaire créé depuis l'app a déjà sa demande au nom de son créateur (`submitted_created`) ; mais la
  conversation ouverte après coup (`startThread` : `partner:reset`, `partner:start-threads`, un partenaire du
  back-office) portait l'étape de son statut sans auteur, donc « Administrateur », même en validation.
- **Ce qui est retenu** : à l'ouverture de sa conversation, un partenaire en validation a l'étape « Partenaire en
  validation » au nom de son premier membre (administrateurs d'abord), reçue par l'équipe (non lue chez elle, pas chez
  l'auteur) ; un statut décidé par l'équipe (accepté, refusé…) reste sans auteur, « Administrateur », reçu par ce membre.
- **Décidé seul** : `startThread(..., read: true)` (les remises à zéro) marque aussi l'équipe comme ayant lu.
- **Portée** : web (module Partner). App : aucun changement. Démo rejouée (`partner:reset`) sur MariaDB.
- **Tranché par** : l'humain
