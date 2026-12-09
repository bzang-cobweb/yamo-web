Remplace en partie : 2026-12-05-etape-logo.md

# `2026-12-09` — Partenaire : le logo, dernière étape du formulaire

- **Type** : décision
- **Question posée** : l'humain, le 2026-12-09 : un formulaire de partenaire, avec l'envoi du logo déplacé à la
  dernière étape.
- **Ce qui est retenu** : le formulaire servi `partner.partner` (création et « Modifier » dans l'app) suit l'ordre
  `PartnerForm::FORM_STEPS` = présentation, contact, logo (à la modification, « Langue » reste en tête) ; le champ
  logo vient après les champs du contact.
- **Décidé seul** : les liens de « Informations » suivent le même ordre (Présentation, Contact, Logo) et sa ligne dit
  « Présentation, contact et logo » (fr, en, de) ; l'étape « Logo » ouverte seule ne change pas.
- **Portée** : web (`Modules/Partner` : `PartnerForm`, traductions, tests). Rien côté app : l'ordre est servi.
- **Vérifié** : `ddev artisan test --compact` ; sur MariaDB, création Présentation → Contact → Logo, modification
  Langue → Présentation → Contact → Logo.
- **Tranché par** : l'humain (ordre du formulaire) ; seul (ordre des liens et leur ligne)
