# `2026-12-13` — Un partenaire garde toujours un administrateur, back-office compris

- **Type** : décision
- **Question posée** : « on ne voit plus la pastille administrateur » puis « comment c'est possible sachant que le
  partenaire qui a créé le partenaire est partenaire d'office » ; proposition acceptée : « oui fais le » (humain, chat
  du 2026-12-13).
- **Constat** : « Orange Box Internet » (créé le 2026-11-23 par l'équipe, avant les partenaires proposés par les membres)
  avait deux comptes rattachés au back-office avec la case « Administrateur » décochée : aucun administrateur. L'app
  garantit un administrateur (le créateur l'est d'office, on ne se retire pas son propre rôle), le back-office non.
- **Décision** : au back-office (comptes d'un partenaire) :
  - un partenaire sans administrateur : le compte rattaché le devient d'office, case cochée ou non ;
  - son seul administrateur ne perd ni son rôle ni son rattachement tant que d'autres comptes y restent (les deux gestes
    sont masqués et refusés) ; il faut d'abord en faire un autre administrateur.
- **Décidé seul** : le seul compte d'un partenaire peut encore être détaché (le partenaire n'a alors plus de compte ; le
  prochain rattaché devient administrateur).
- **Données locales** : Awa Ngono remise administratrice des partenaires 13 (Orange Box Internet) et 14, et le premier
  compte rattaché des partenaires 15 et 16, à la main
  (base de développement seulement ; aucune reprise de données en production).
- **Portée** : `Partner::isLastAdmin`, `Partner::ensureAdmin`, `UsersRelationManager`, test `PartnerResourceTest`.
- **Tranché par** : humain.
