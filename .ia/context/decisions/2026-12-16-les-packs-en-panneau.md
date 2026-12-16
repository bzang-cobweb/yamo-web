# `2026-12-16` — « Voir les packs » de « Mes packs » : « Les packs », un formulaire en deux étapes dans un panneau

- **Type** : décision
- **Question posée** : « espace annonceur -> mes packs -> voir les packs ouvre un formulaire sur un panel : titre panel :
  les packs ; titre formulaire : x packs disponibles ; step 1 : description texte packs, sélecteur des packs, bouton
  prendre ce pack seulement si un pack est sélectionné ; step 2 : même texte que celui du nom » (humain, chat du
  2026-12-16). L'agent a présenté l'ajout d'app nécessaire (bouton d'étape visible une fois un champ rempli) : « Oui,
  ajoute-le » ; formule cochée d'office : « Rien de coché ».
- **Décision** : le bouton « Voir les packs » en bas de « Mes packs » ouvre « Les packs » dans un panneau :
  « Packs » dans la barre (d'abord « Les packs »), sans titre dans le contenu (d'abord « 3 packs disponibles », retiré :
  « enlever le titre x packs disponibles et renommer titre du panel par packs »), sans « Étape x sur y » :
  1. le texte de « Packs » au-dessus des formules, sans recherche, une seule, rien de coché ; « Prendre ce pack »
     n'apparaît qu'une fois une formule choisie ;
  2. le nom du pack, obligatoire, avec au-dessus le même texte que dans « Prendre un pack » ; « Enregistrer » prend le
     pack, sans offre (elles s'y ajoutent depuis « Mes packs ») ; gratuit, il démarre ; payant, il attend le paiement.
     Le panneau se ferme sur « Pack pris. S'il est payant, sa référence et le paiement sont dans « Mes packs ». ».
- **Remplace** : « Voir les packs » vers la liste « Packs » (décision 2026-12-15-mes-packs-bouton-prendre-un-pack). La
  liste « Packs » reste, ouverte depuis la page d'une offre.
- **Mécanisme** : serveur — `PackChooseForm` (`subscription.pack.choose_plan`), `POST /api/v1/subscription-packs`
  (`SubscriptionPackController::choose`), `MyPackListing::footerFor()` (`opens_in: sheet`), `Step::submitWhenFilled()`
  (paquet form, `submit_when_filled`) ; clé `pack.taken` (fr, en, de). App — capacité générique : le
  bouton d'une étape n'apparaît qu'une fois le champ servi rempli.
- **Portée** : serveur et app ; tests `PackPurchaseTest`, `FieldTest` ; app `FormSteps`. Nouvelle version de l'app
  nécessaire.
- **Tranché par** : humain.
