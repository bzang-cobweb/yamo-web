# `2026-12-03` — Chaque partenaire a son fil dès son premier compte

- **Type** : décision
- **Complète** : 2026-12-03-mes-partenaires-carte-vers-messages.md, 2026-12-03-partenaire-page-de-gestion.md
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « le clic sur les cards dirige toujours vers la page
  publique », puis « tous les clics sur les cards ne dirigent pas au même endroit » ; constat : les partenaires créés au
  back-office n'ont pas de fil, leur carte retombe sur la page publique ; proposition : leur ouvrir un fil.
- **Ce qui est retenu** :
  - `PartnerNotifierService::startThread()` : un partenaire qui a un compte et pas de fil en reçoit un, la notification
    de son statut, à son premier compte (administrateurs d'abord), dans l'onglet seulement (ni e-mail ni SMS).
  - Au back-office, rattacher un compte à un partenaire l'appelle (`UsersRelationManager`, après « Rattacher ») ; la
    notification est non lue : le compte apprend qu'il est rattaché.
  - Rattrapage, une fois : `php artisan partner:start-threads`, notifications déjà lues ; joué en local.
  - Toucher une carte de « Mes partenaires » ouvre donc toujours la page de ses messages, sa page de gestion ; le repli
    sur la page publique reste dans le code pour un partenaire sans fil.
- **Motif** : un même geste, un même endroit.
- **Portée** : web (`PartnerNotifierService`, `UsersRelationManager`, `StartPartnerThreadsCommand`, provider, textes
  `partner.start_threads`, `StartPartnerThreadsTest`). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat) ; la notification de statut comme premier message, l'onglet seul,
  le rattrapage déjà lu : décidés seuls.
