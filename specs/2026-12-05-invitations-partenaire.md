# Invitations de membres d'un partenaire

Validation : non — exécuté en mode nuit le 2026-12-05

## Demande

Dans le chat, le 2026-12-05 : « comment on ajoute un membre comme user_partners dans l'app ? » ; l'ajout direct écarté
(« Direct add pose un problème de confidentialité. on n'est pas censé voir les noms des membres ») ; la proposition
d'invitations acceptée (« Oui, écris-le »), puis « passe en mode nuit » et « c'est une notification dans le fil type
partenaire ».

## Ce que j'ai compris

- Un administrateur d'un partenaire invite quelqu'un par son e-mail ou son téléphone (« Inviter un membre »). La
  réponse est toujours « Invitation envoyée » : elle ne dit jamais si un compte existe, ni à qui il appartient.
- Le contact a un compte (e-mail ou téléphone **vérifié**) : il reçoit une notification « Invitation » dans le fil du
  partenaire (`partner:group:{id}`), avec « Accepter » et « Refuser ». Tant qu'il n'est pas membre, il ne voit dans ce
  fil que sa propre invitation ; les membres, eux, ne la voient pas (elle ne porte que le partenaire, mais n'a de sens
  que pour l'invité).
- Pas de compte : un e-mail ou un SMS l'invite à s'inscrire dans l'app ; l'invitation attend. À l'inscription (ou à la
  vérification d'un e-mail ou d'un téléphone), elle se rattache au compte et la notification arrive.
- Accepter : il devient membre (pas administrateur) et voit tout le fil. Refuser : rien ne change.
- L'administrateur voit « Invitations en attente » : le contact qu'il a saisi, masqué (« j•••@domaine », « +237 ••• 67 »),
  et la date d'expiration ; jamais un nom. Il peut annuler une invitation. Une invitation expire après 14 jours.
- Le rôle `partner_user` n'existe pas : être membre, c'est une ligne de la table `partner_user`.

## Découpage

1. Table `partner_invitations`, modèle, statut, service (inviter, rattacher, répondre, annuler).
2. Notification « Invitation » dans le fil du partenaire, visible de son seul destinataire ; e-mail ou SMS à un contact
   sans compte ; rattachement à l'inscription et à la vérification d'un contact.
3. Formulaires servis : « Inviter un membre » (panneau), « Accepter » / « Refuser » sur la page de l'invitation ;
   « Invitations en attente » (liste en panneau) et l'invitation (panneau, « Annuler l'invitation ») ; les deux entrées
   dans le menu ⋮ de la liste des membres, pour un administrateur.
4. Tests, décisions, bilan.

## Critères de succès (état observable)

- Inviter un e-mail ou un téléphone répond le même « Invitation envoyée », que le compte existe ou non, qu'il soit déjà
  membre ou déjà invité ; un non-administrateur ne peut pas inviter (403/404).
- Un compte invité voit l'invitation dans ses notifications, et dans le fil du partenaire rien d'autre ; les membres ne
  la voient pas ; aucun nom ni contact de l'invité n'apparaît chez les membres avant qu'il accepte.
- « Accepter » fait de lui un membre non administrateur, qui voit alors tout le fil ; « Refuser » ne change rien ; une
  invitation traitée, annulée ou expirée n'a plus de boutons et ne s'accepte plus.
- Un contact sans compte reçoit un e-mail ou un SMS ; en s'inscrivant avec ce contact vérifié, il reçoit l'invitation.
- Un administrateur voit les invitations en attente de son partenaire avec le contact masqué et l'expiration, et en
  annule une ; un autre compte n'en voit aucune.
- Toute la suite de tests passe ; aucun changement dans l'app mobile.

## Ce que j'ai décidé seul

- Seul un contact vérifié rattache une invitation à un compte (un e-mail non vérifié pourrait appartenir à un autre) ;
  sinon, c'est l'adresse qui reçoit l'e-mail, comme pour un contact sans compte.
- L'invitation est visible de son seul destinataire, même dans le fil d'un groupe : une liste de types « au seul
  destinataire » dans `NotificationThreads`, que le module Partner remplit.
- Pas de notification aux administrateurs quand un invité accepte ou refuse : le nouveau membre apparaît dans la liste.
- Réinviter un contact déjà invité repousse l'expiration sans renvoyer de message (pas de relance en boucle) ; inviter
  un membre ne fait rien.
- L'expiration se lit à la date (`expires_at`) : pas de tâche planifiée.
- Le texte de l'invitation nomme le partenaire, jamais l'administrateur qui invite.
