# `2026-12-05` — Page « Partenaires » : sans logo, plus de place réservée

Remplace : 2026-11-24-partenaires-cartes-sans-logo-vides.md

- **Type** : décision
- **Question posée** : « si pas de logo enlever l'espace réservé au logo ».
- **Ce qui est retenu** : sur une carte de la page « Partenaires », sans logo, le cadre du logo n'est plus dessiné : le nom (et le slogan) commence au bord de la carte. Avec un logo, rien ne change.
- **Motif** : demande de l'humain ; la carte est dessinée par l'app (`PartnersScreen`), seul l'app peut la changer. **Demande une nouvelle version de l'app.**
- **Corollaires** : `PartnerScreens.test.tsx` (un partenaire avec logo garde son cadre ; sans logo, aucun cadre). Vérifié au simulateur.
- **Tranché par** : humain, 2026-12-05
