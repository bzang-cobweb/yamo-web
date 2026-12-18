# `2026-12-18` — Mise en avant : « abonnement », pas « pack »

- **Type** : décision
- **Question posée** : « pour ces 2 utiliser le terme abonnement et non pack ».
- **Ce qui est retenu** : pour `offer_featured` et `offer_boosted`, partout où l'utilisateur ou l'équipe les lit :
  - leur nom : « Abonnement À la une », « Abonnement En vedette dans la région » (sans nombre d'annonces) ;
  - leur formule : « À la une : 1 mois · 10 000 FCFA » (« En vedette dans la région : … »), dans le panneau
    « Paiement » et les lignes du fil (« paiement indiquer à la une ou en vedette ») ;
  - leur fil : le titre de l'annonce sous leur nom, « Voir l'annonce » dans le menu ⋮, qui mène à la page de l'annonce ;
  - leurs notifications : « Pour mettre en avant « titre de l'annonce » pendant 1 mois… », « … est mise en avant
    jusqu'au … » ;
  - le back-office : « Abonnement À la une » dans la liste des abonnements.
- **Portée** : web (`SubscriptionPack::isPromotion`, `promotedTarget`, `kindLabel`, `infoLine`, liens ; `PackPaymentForm`,
  écouteurs du fil, `SubscriptionNotification`, liste des abonnements, traductions). Le code garde le mot « pack ».
- **Tranché par** : humain
