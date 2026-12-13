Remplacée en partie par : 2026-12-13-invitation-recue-formulaire.md

# `2026-12-13` — « Invitations reçues » : chaque invitation s'ouvre dans un panneau

- **Type** : décision
- **Question posée** : « dans la liste des invitations reçues ouvrir chaque invitation reçue dans un panel » (humain,
  chat du 2026-12-13).
- **Décision** :
  - dans « Invitations reçues », toucher une invitation ouvre son sous-menu (`invitations.{id}`) dans un panneau, par-dessus
    la liste, plus sur un nouvel écran ;
  - dans ce panneau, « Accepter » et « Refuser » ouvrent leur formulaire par-dessus, en panneau ; une fois envoyé, les
    panneaux se ferment, le message s'affiche et la liste se recharge ;
  - « Voir la page publique » ferme d'abord le panneau, puis ouvre la page du partenaire.
- **Mécanisme** : serveur — les lignes servent `menu` + `opens_in: sheet`, et `form`, `record`, `opens_in: sheet` pour
  « Accepter » et « Refuser » (le `link` reste pour une app qui ne les ouvre pas ainsi). App — le panneau d'un sous-menu
  ouvre les formulaires servis en panneau et se ferme avant d'ouvrir un autre écran (`ProfileMenuLinks.onLeave`) :
  règle générale pour tout sous-menu en panneau.
- **Portée** : serveur (`ReceivedInvitationsMenu`, test) ; app (`ProfileMenuLinks`, `ProfileSubMenuScreen`, test).
  Changement d'app demandé par l'humain.
- **Tranché par** : humain.
