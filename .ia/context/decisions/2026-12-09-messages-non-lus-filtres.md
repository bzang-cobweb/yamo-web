# `2026-12-09` — « Messages » : le nombre de messages non lus, selon les filtres

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « in messages page show number of unread according to
  filter ».
- **Ce qui est retenu** : sous les filtres de « Messages » (et de « Messages » de « Mes offres »), en titre, le nombre de
  messages non lus des conversations de la liste, filtres et recherche compris : « 3 messages non lus », « 1 message non
  lu ». Sans filtre, le même nombre que la pastille de l'onglet. Aucun : pas de titre.
- **Décidé seul** : compter les messages (comme la pastille), pas les conversations ; rien quand il n'y en a pas (plutôt
  que « Aucun message non lu ») ; le titre servi existant de la liste (`heading`), aucune capacité nouvelle dans l'app ;
  `Listing::filteredFor()` ajouté au paquet pour agréger la liste filtrée (sans ordre, pour MariaDB).
- **Portée** : web (module Conversation, paquet form). App : aucun changement.
- **Tranché par** : l'humain
