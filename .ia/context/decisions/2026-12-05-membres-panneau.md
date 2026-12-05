Remplacée par : 2026-12-05-membre-formulaire-servi.md

Remplace en partie : 2026-12-05-page-partenaire-membres-historique-statistiques.md (les boutons sur les cartes des membres)

# `2026-12-05` — Liste des membres : toucher un membre ouvre son panneau

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « pourquoi enlever le panel qui ouvrait un membre ? » ;
  explication : le panneau est dans l'app et une liste servie ne savait pas l'ouvrir ; proposition : le rebrancher ;
  réponse : « Oui, le panneau ».
- **Ce qui est retenu** :
  - la carte d'un membre (`PartnerMembersListing`) ne montre que sa photo ou ses initiales, son nom et « Administrateur » ;
    la toucher ouvre le panneau `partner.member` (enregistrement « partenaire.compte », `ListItem::tap` avec `panel`),
    titré de son nom ;
  - app : `PartnerMemberPanel` montre la même fiche que dans le fil (`MemberCard` : photo, téléphone, e-mail,
    l'interrupteur « Administrateur » et « Retirer du groupe » pour un administrateur) ; retiré, le panneau se ferme ;
    la liste est relue à la fermeture d'un panneau (`ProfileListScreen`), pour montrer un changement ;
  - plus de boutons « Faire administrateur », « Retirer l'administrateur » ni « Retirer du groupe » sur la carte ; les
    routes `members/{user}/admin` ajoutées pour eux sont retirées (le panneau utilise `PATCH members/{user}`).
- **Portée** : `PartnerMembersListing`, routes, `PartnerMemberController`, traductions, tests ; app : `PartnerMembers`
  (`PartnerMemberPanel`), `ActionPanel` (`onDone`), `ProfileListScreen` (même version que 2026-12-05-page-partenaire).
- **Tranché par** : humain
