# `2026-12-18` — « Prendre un pack » depuis une annonce : l'étape de confirmation avec le paiement

- **Type** : décision
- **Question posée** : « quand je créé un pack depuis une annonce, à la fin je n'ai pas l'étape de confirmation avec les
  informations de paiement ».
- **Ce qui est retenu** :
  - « Prendre un pack » (et « Mettre à la une », « Mettre en vedette dans la région ») depuis la page d'une annonce : un
    pack payant ouvre ensuite, dans le même panneau, la confirmation de cet achat (`subscription.confirmation`, suite
    `next`, comme l'abonnement d'un partenaire, décision 2026-12-16-abonnement-partenaire-confirmation) : le pack et son
    prix par mois, sa référence, « Paiement en attente », les indications de paiement du pays. Un pack gratuit, validé
    aussitôt : pas d'étape, le panneau se ferme.
  - La confirmation d'un pack d'annonces : titre du panneau « Prendre un pack » ou celui de la mise en avant ; texte
    « Votre pack est enregistré et l'annonce y a sa place… » ; champ « Pack » (« Pack 5 annonces · 15 000 FCFA par
    mois »). Celle d'un partenaire ne change pas.
  - Le message de l'envoi devient « Pack pris, l'annonce y est ajoutée. » : la confirmation donne la référence et le
    paiement.
- **Portée** : web (`PackTakeForm`, `SubscriptionPackController::take`, `SubscriptionConfirmationForm`, traductions
  `confirm.pack_*`). App : aucun changement, elle suit déjà la suite `next`.
- **Pas fait** : « Prendre ce pack » depuis « Tarifs » et « Les packs » de « Mes packs » ferment toujours le panneau,
  avec le message « sa référence et le paiement sont dans « Mes packs » ».
- **Tranché par** : session (lecture de la demande)
