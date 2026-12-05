# `2026-12-05` — Commande `partner:reset`

- **Type** : décision
- **Question posée** : « reset booking et reset partenaire » ; aucune commande ni démo de partenaires n'existait ; choix de l'humain : « Write a partner:reset ».
- **Ce qui est retenu** : `ddev artisan partner:reset [--force]`, sur le modèle de `booking:reset` : vide les notifications des fils de partenaires (`thread` en `partner:…` : statut, invitations, nouveaux membres, messages) et toutes les invitations, puis rouvre le fil de chaque partenaire qui a des comptes, la notification de son statut déjà lue (comme `partner:start-threads`). Ne touche ni aux partenaires, ni à leurs membres, ni à leurs abonnements et fils d'abonnement (`subscription:…`). Refusée en production ; confirmation sans `--force`.
- **Motif** : pas de données de démonstration de partenaires à recréer ; repartir de fils propres pour tester.
- **Portée** : `Modules/Partner/app/Console/ResetPartnersCommand.php`, inscrite dans `PartnerServiceProvider`.
- **Corollaires** : `ResetPartnersCommandTest` (vide, rouvre, épargne l'abonnement ; refus en production).
- **Tranché par** : humain (la commande) ; session (le périmètre), 2026-12-05
