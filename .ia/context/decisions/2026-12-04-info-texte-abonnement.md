Remplacée en partie par : 2026-12-05-info-abonnement-indications-paiement.md

# `2026-12-04` — « Info » d'une notification d'abonnement : son texte sous l'en-tête

- **Type** : décision
- **Complète** : 2026-12-04-fil-abonnement-etapes.md, 2026-11-27-detail-sans-zone-fixe.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « remettre les informations de l'abonnement dans info » ;
  le changement de l'app présenté (« Info » n'affichait le texte que sans en-tête, et le titre de l'offre est désormais
  en tête), il répond : « remettre les mêmes informations avec Momo et orange comme tout à l'heure. Reprendre les mêmes
  infos ».
- **Ce qui est retenu** : la page d'une notification sert `info_text` (faux par défaut) ; vrai, l'app affiche dans
  « Info » le texte de la notification sous l'en-tête. Le module Subscription le demande pour ses notifications
  (`ShowSubscriptionTextInInfo`) : « Info » montre le titre de l'offre (ou le nom du partenaire), puis l'abonnement, la
  référence et les instructions de paiement (Orange Money, MTN MoMo), comme dans l'e-mail.
- **Motif** : la demande ; une capacité générique, servie par le serveur (règle serveur-d-abord, accord de l'humain).
- **Portée** : web : `NotificationResource` (`info_text`), `ShowSubscriptionTextInInfo`, `Subscription\EventServiceProvider`
  (découverte des événements coupée, la liste est explicite) ; test `SubscriptionTest`. App : `NotificationDetail.info_text`,
  `NotificationDetailScreen` ; test `NotificationDetailScreen.test`. Une app pas encore redéployée garde « Info » sans
  le texte.
- **Tranché par** : l'humain.
