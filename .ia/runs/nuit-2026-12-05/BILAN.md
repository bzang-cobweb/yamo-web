# Nuit du 2026-12-05 — Stay (web)
Branche : nuit/2026-12-05 (depuis main@956e9a7d)
État : terminée avec réserves

## Ce qui attend votre attention

- Rien n'a été vu dans l'app : seul le contenu servi est testé (le menu ⋮ de la liste des membres, le panneau
  « Inviter un membre », les boutons « Accepter » / « Refuser » d'une invitation).
- Les envois réels d'e-mail et de SMS à un contact sans compte ne sont pas vérifiés (le SMS ne part qu'au journal).

## Fait

- **Invitations de membres d'un partenaire** (contrat `specs/2026-12-05-invitations-partenaire.md`) :
  - commits 395335ad (contrat) et faf59efa (fonction, décision, tests) ;
  - `PartnerInvitationTest` (6 tests) ; toute la suite passe (1157 tests) ;
  - vérification indépendante : GO, 0 écart bloquant (`02-qa-check-invitations.md`) ; son écart mineur (deux réponses
    simultanées) corrigé par une relecture sous verrou ;
  - contrat clos (« Ce qui a été fait », « Pas vérifié », « En suspens »).

## Reste à faire

- Voir les invitations dans l'app (simulateur) : menu ⋮ des membres, « Inviter un membre », « Accepter » / « Refuser ».
- Production : lancer la migration `partner_invitations`.
- En suspens du contrat : relancer une invitation, prévenir les administrateurs d'une acceptation, lien d'inscription.

## Décidé seul

- Seul un contact vérifié rattache une invitation à un compte ; sinon, le contact reçoit un e-mail ou un SMS.
- L'invitation est lue par son seul destinataire, même dans le fil du partenaire : les membres ne la voient pas.
- Réinviter repousse l'expiration sans renvoyer de message ; inviter un membre ne fait rien ; la réponse est toujours
  la même.
- Pas de notification aux administrateurs quand l'invité répond ; pas de tâche planifiée pour l'expiration.
- Les deux entrées (« Inviter un membre », « Invitations en attente ») dans le menu ⋮ de la liste des membres, pour un
  administrateur ; aucun changement de l'app.

## Défauts trouvés

- Corrigé : deux réponses simultanées à une invitation pouvaient toutes deux passer (relevé par la vérification).
