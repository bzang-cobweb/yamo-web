Remplacée en partie par : 2026-12-05-demande-abonnement-sans-expiration.md

# `2026-12-04` — Le fil d'une notification d'abonnement : le titre de l'offre, l'auteur de la demande, l'abonnement à chaque étape

- **Type** : décision
- **Complète** : 2026-12-04-fil-des-abonnements.md, 2026-12-04-notification-abonnement.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « dans le fil d'une notification d'abonnement, garder le
  titre de l'offre. dans le rajouter l'auteur si c'est une prolongation, le prix et le nombre de mois ».
- **Ce qui est retenu** :
  - la page d'une notification d'abonnement d'une offre a l'en-tête de l'offre, comme une demande ou un message : son
    titre (le titre de la page) vers sa fiche, son titre composé (`AddOfferToSubscriptionThread`, module Offer) ; un
    partenaire garde l'en-tête de son fil de groupe (son nom) ;
  - l'étape de la demande (la prolongation) porte son auteur (`user_id`, `HasNotificationUser`) : « Toi » pour lui, son
    nom pour les autres comptes d'un partenaire ; la validation et le refus viennent de l'équipe, sans nom ;
  - chaque étape dit l'abonnement : « Demande d'abonnement · 3 mois · 13 500 FCFA », « Abonnement refusé · … » ; validée,
    sa fin d'affichage en plus : « Abonnement validé · 3 mois · 13 500 FCFA · jusqu'au 4 mars 2027 » (demande du chat :
    « dans abonnement validé rajouter jusqu'au x dans le fil ») ; une demande, la fin d'affichage au moment de la
    demander : « Demande d'abonnement · 3 mois · 13 500 FCFA · expire le 4 déc. 2026 » (demande du chat : « dans demande
    d'abonnement rajouter expire le x ») ; elle est lue à la création de la notification et gardée dans ses données
    (`expires_on`), pour ne pas changer une fois l'abonnement validé ; sans fin, rien
    (`SubscriptionNotificationFilter::step()`, lu à l'affichage).
- **Motif** : la demande.
- **Portée** : web : `SubscriptionNotification`, `SubscriptionNotificationFilter`, `AddOfferToSubscriptionThread`,
  `Offer\EventServiceProvider` ; test `SubscriptionTest`. Les demandes déjà envoyées n'ont pas d'auteur (complétées en
  base locale). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat).
