# `2026-12-25` — L'annonceur est prévenu quand un client donne son avis

Complète : 2026-12-07-noter-le-membre.md (question laissée ouverte), 2026-12-07-note-par-mail-et-sms.md

- **Type** : décision
- **Demande de l'humain** : « Prévenir l'annonceur » (chat du 2026-12-25), en réponse à la proposition de la session.
- **Ce qui est retenu** :
  - au premier avis d'un client, l'annonceur reçoit un e-mail et/ou un SMS selon ses réglages, rien dans l'app, rien quand l'avis change ;
  - sans la note tant qu'il n'a pas noté le client (« Donnez le vôtre pour le lire »), avec la note ensuite ;
  - un client qui ne peut pas noter (blocage) lit la date où l'avis s'affichera, au lieu de « Donnez le vôtre pour le lire ».
- **Motif** : l'annonceur n'apprenait un avis qu'en ouvrant la réservation ; prévenu, il note plus souvent et l'avis devient public plus tôt.
- **Décidé seul** :
  - une seule notification pour les deux sens (`ReviewReceived`, à la place de `GuestReviewed`) ;
  - un bouton vers la page de la réservation dans l'e-mail, pour les deux ;
  - les textes « après votre visite » retirés : une visite ne donne pas d'avis.
- **Corollaire** : un avis supprimé par le client puis redonné prévient de nouveau : c'est un nouvel avis.
- **Portée** : web, module Offer. Rien dans l'app.
- **Tranché par** : l'humain (la demande) ; session (détails).
