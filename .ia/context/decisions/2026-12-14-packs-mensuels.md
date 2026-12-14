# `2026-12-14` — Packs d'offres mensuels

- **Type** : décision
- **Question posée** : « pour les packs, le prix mensuel est le même mais c'est le nombre d'offre qui change » ; lu
  comme : prix par offre, packs mensuels, ou nombre d'offres en titre ?
- **Réponse de l'humain** : « Packs mensuels ».
- **Ce qui est retenu** : une formule d'offre dure toujours un mois ; seules sont proposées (formulaire « Prolonger »,
  « Tarifs ») celles de 1 mois (`Subscription::scopeOfferedFor`) ; elles diffèrent par leur nombre d'offres. Au
  back-office, la durée est cachée pour une offre et enregistrée à 1 ; l'unicité se vérifie sur le nombre d'offres.
  « Tarifs » des offres : « 5 offres » en titre, « 15 000 FCFA par mois » dessous, puis « Soit 3 000 FCFA par offre » ;
  la pastille verte compare le prix par offre et par mois au plus cher (`Subscription::unitPrice`). « Prolonger » :
  « 5 offres », « 15 000 FCFA par mois ». Prolonger un pack l'allonge d'un mois.
- **Motif** : un pack se paie au mois ; on choisit sa taille.
- **Portée** : formules d'offres ; les partenaires gardent leurs durées.
- **Corollaires** : un pack à 0 garde une durée en mois (décision 2026-12-14-pack-gratuit-en-mois) ; remplace, pour les offres, « 12 mois · Jusqu'à 5 offres » (décision
  2026-12-14-packs-choix-de-mise-en-oeuvre) ; les formules d'offre de plusieurs mois déjà en base restent mais ne sont
  plus proposées, sauf à 0.
- **Tranché par** : l'humain
