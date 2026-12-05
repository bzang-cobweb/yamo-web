# `2026-12-05` — Un champ répété peut ouvrir chaque groupe dans un panneau

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « bloc informations n'ouvre pas le panel dans le formulaire
  de création » ; deux voies proposées ; « option 2 repeater form is serve by server ? » ; réponse : les sous-champs
  sont servis, seul le panneau est une capacité nouvelle de l'app ; « yes option 2 ».
- **Ce qui est retenu** :
  - capacité générique : `Field::repeater()->inPanel($submit, $remove)` sert `repeater.panel` (libellés « Valider » et
    « Supprimer ») ; l'app montre alors une ligne par groupe (son titre, bordée de rouge s'il a une erreur) ; ajouter ou
    toucher une ligne ouvre ses sous-champs, servis, dans un panneau à la hauteur de son contenu, sur un brouillon ;
    « Valider » (inactif tant qu'un sous-champ obligatoire est vide) le remet dans le formulaire, « Supprimer » l'en
    retire ; le formulaire s'enregistre avec tous ses groupes, comme avant ; sans `panel`, la section qui s'ouvre sur
    place ne change pas ;
  - les blocs d'informations du formulaire d'une offre s'en servent, à la création comme dans l'étape « Informations »
    de sa page (décision 2026-12-05-informations-etape-langue).
- **Motif** : le même panneau pour un bloc à la création et à la modification.
- **Portée** : `packages/form` (`Field::inPanel`, contrat), `OfferForm`, traductions (`informations.panel_submit`),
  `OfferSpaceApiTest` ; app : types, `RepeaterField` (`RepeaterInPanel`), `RepeaterField.test.tsx`. **Nouvelle version
  de l'app** nécessaire ; les versions actuelles gardent les sections sur place.
