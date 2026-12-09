Remplacée en partie par : 2026-12-05-invitation-acceptee-administrateurs.md ; 2026-12-09-sans-notifications-execution.md
# `2026-12-05` — Un administrateur invite un membre ; l'ajout direct est écarté

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « comment on ajoute un membre comme user_partners dans
  l'app ? » ; l'ajout direct écarté (« Direct add pose un problème de confidentialité. on n'est pas censé voir les noms
  des membres ») ; la proposition d'invitations acceptée (« Oui, écris-le ») ; « c'est une notification dans le fil type
  partenaire ». Le reste : tranché par la session de nuit (contrat `specs/2026-12-05-invitations-partenaire.md`).
- **Ce qui est retenu** :
  - table `partner_invitations` (partenaire, auteur, `channel` `email`/`phone`, `contact` normalisé, compte rattaché,
    statut `pending`/`accepted`/`declined`/`cancelled`, `expires_at` à 14 jours, `responded_at`) ; « Expirée » se lit à la
    date, sans tâche planifiée ;
  - « Inviter un membre » (`partner.invite`, panneau, `POST partners/{partner}/invitations`, `manageMembers`) : un e-mail
    ou un téléphone, comme à la connexion ; la réponse est toujours vide puis « Invitation envoyée » : compte ou non,
    déjà membre (rien), déjà invité (l'expiration repart, sans nouveau message) ;
  - seul un contact **vérifié** rattache l'invitation à un compte : il reçoit `PartnerInvitationReceived` dans le fil
    `partner:group:{id}` (et par ses canaux) ; sinon le contact reçoit un e-mail ou un SMS (`PartnerInvitationSent`,
    `Notification::route`) qui l'invite à s'inscrire ; l'invitation se rattache dès qu'un compte vérifie ce contact
    (`User::saved`, déclaré dans le module Partner : inscription, connexion, vérification, changement d'e-mail ou de
    téléphone) ;
  - l'invitation est lue par son **seul destinataire**, même dans le fil du groupe (`NotificationThreads::registerRecipientOnly`) :
    l'invité ne voit dans ce fil que son invitation, les membres ne la voient pas ;
  - sa page : « Partenaire · Invitation », son statut en tête, pas de menu pour un non-membre ; tant qu'elle attend,
    « Accepter » et « Refuser » en bas (`partner.invitation.accept` et `.decline`, `POST partner-invitations/{id}/answer`) ;
    accepter rattache le compte au partenaire, pas administrateur, et il lit alors tout le fil ;
  - dans le menu ⋮ de la liste des membres, pour un administrateur : « Inviter un membre » et « Invitations en attente »
    (`partner.invitations`, en panneau) : le contact masqué et l'expiration, jamais un nom ; une carte ouvre l'invitation
    (`partner.invitation`, « 12.7 ») avec « Annuler l'invitation » en rouge ;
  - le texte nomme le partenaire, jamais l'administrateur qui invite ; pas de notification aux administrateurs quand
    l'invité répond.
- **Motif** : ne jamais montrer à un administrateur le nom d'une personne qui n'a pas accepté, ni lui dire si un contact
  a un compte ; ne rattacher qu'un contact prouvé.
- **Portée** : module Partner (migration, `PartnerInvitation`, `PartnerInvitationService`, notifications, formulaires,
  `PartnerInvitationsListing`, `PartnerMembersListing`, `AddPartnerToNotificationThread`, `PartnerNotificationFilter`,
  routes, traductions fr/en/de, tests) ; module Notification (`NotificationThreads`). Aucun changement de l'app.
- **Corollaires** : relancer, renvoyer ou nettoyer les invitations expirées n'existe pas ; un administrateur ne voit pas
  les invitations refusées ou expirées.
