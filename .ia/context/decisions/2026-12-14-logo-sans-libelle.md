# `2026-12-14` — Formulaire du logo d'un partenaire : sans libellé sur le champ

- **Type** : décision
- **Question posée** : « partenaire logo form enlever le label sur le champ » (humain, chat du 2026-12-14).
- **Décision** : dans le formulaire « Logo » d'un partenaire, le champ du logo n'affiche plus son libellé « Logo » (le
  titre du formulaire le dit déjà) ; il reste lu par l'accessibilité et nomme le champ dans les messages d'erreur.
- **Mécanisme** : `Field::hideLabel()`, déjà servi (`label_hidden`). Aucun changement d'app.
- **Portée** : serveur — `PartnerForm`, test.
- **Tranché par** : humain.
