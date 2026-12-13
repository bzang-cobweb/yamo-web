# `2026-12-14` — Cartes de « Membres » : depuis quand la personne est membre

- **Type** : décision
- **Question posée** : « membres cards ajouter la date depuis laquelle la personne est membre » (humain, chat du
  2026-12-14).
- **Décision** : sur chaque carte de la page « Membres » d'un partenaire, sous le nom, « Depuis le 14 déc. 2026 » (« enlever membre et mettre juste depuis », même chat)
  (le jour, le mois court et l'année de son rattachement : « affiché le jour le mois court et l'année », même chat),
  comme sous la photo de son panneau, qui passe au même format (décision 2026-12-05-avatar-sous-titre).
- **Mécanisme** : un seul domicile pour ce texte, `Partner::memberSince()`, utilisé par la carte et par le panneau.
- **Espacement** : sur une carte de personne (« avatar »), le nom et la ligne dessous sont rapprochés (« diminuer
  l'espace entre nom et date », même chat) : `Spacing.half` au lieu de `Spacing.two`.
- **Portée** : serveur — `Partner`, `PartnerMembersListing`, `PartnerMemberForm`, test ; app — `ListItemCard`
  (l'espacement).
- **Tranché par** : humain.
