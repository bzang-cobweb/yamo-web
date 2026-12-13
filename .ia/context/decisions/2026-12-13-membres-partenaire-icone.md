# `2026-12-13` — Membres d'un partenaire : l'icône d'utilisateur sans photo

Remplace : 2026-12-05-membres-initiales.md (les initiales dans un cercle)

- **Type** : décision
- **Question posée** : « page partenaire membres mette icone user si pas de photo » (humain, chat du 2026-12-13).
- **Décision** : sur la page des membres d'un partenaire, dans le panneau d'un membre et dans la liste des comptes du
  partenaire, un membre sans photo a l'icône d'utilisateur, plus ses initiales, comme « Mon profil » et la page d'un
  membre (décisions 2026-12-12-profil-icone-utilisateur, 2026-12-09-icone-utilisateur).
- **Mécanisme** : le serveur sert des initiales vides ; l'app (`Avatar`) dessine alors l'icône. Aucun changement d'app.
- **Portée** : serveur — `PartnerMembersListing`, `PartnerMemberForm`, `PartnerResource`, test.
- **Tranché par** : humain.
