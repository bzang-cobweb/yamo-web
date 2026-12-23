# `2026-12-23` — Tous ceux qui lisent un fil sont avertis, dans tous les fils

- **Type** : décision
- **Remplace en partie** : `2026-12-04-fil-abonnement-partenaire-a-part.md`, `2026-11-27-partenaire-message-sans-relais.md`,
  `2026-12-13-nouveau-membre-dans-le-fil.md`, `2026-11-24-notifications-fil-de-groupe.md` (un seul destinataire), et les contrats
  `2026-12-22-rappels-de-fin-de-pack` (« une seule personne par pack ») et `2026-12-23-annuler-une-prolongation-impayee`
  (« sans prévenir personne »).
- **Question posée** : quand l'équipe répond à un simple membre, seul un administrateur était averti.
- **Réponse de l'humain** : « tout le monde qui lit le fil doit être averti » ; « j'ai bien dit c'est fait pour tous les fils » ;
  « les fils booking, question, .... je dis bien tous » (chat du 2026-12-23).
- **Ce qui est retenu** : chaque message et chaque étape d'un fil est non lu et envoyé par e-mail et SMS, selon les réglages de
  chacun, à tous ceux qui le lisent, sauf à celui qui agit.
  - Validation d'un partenaire : tous ses membres ; l'équipe pour ce qui vient de l'app.
  - Abonnement, mise en vedette : tous ceux qui les lisent ; l'équipe pour un message, une demande de paiement, une annulation.
  - Réservation, question : l'autre partie ; le rappel de la veille aux deux (déjà le cas).
  - Signalement : l'équipe dès son envoi ; son auteur à chaque réponse. Mesure : le membre, compte restauré compris.
- **Limites** : un compte suspendu l'a seulement dans son fil. « Vous pouvez le prolonger » ne se dit qu'à qui le peut. Celui qui
  demande un abonnement reçoit quand même comment payer. L'équipe n'est pas avertie de ce qu'elle décide elle-même. Un rattrapage
  (`partner:start-threads`, `partner:reset`, `auth:open-report-threads`) n'avertit personne.
- **Portée** : `PartnerNotifierService`, `SubscriptionService`, `SubscriptionPack::threadReaders`, `PackReminderService`,
  `PackDaysService`, `MemberReportThreadService::start`, `MemberMeasureService`, `MessageService::send` (`$alerted`).
- **Corollaires** : un partenaire de cinq membres envoie jusqu'à cinq SMS par étape. La notification push reste à faire
  (`specs/2026-12-23-messagerie-instantanee.md`, mis de côté).
- **Tranché par** : humain ; les limites, par la session.
