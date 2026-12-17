# `2026-12-17` — Page « Abonnement » d'un partenaire : « Paiement » comme sur la page d'un pack

- **Type** : décision
- **Question posée** : « lien paiement page abonnement faire comme lien paiement page pack », puis « paiement garder la
  même icone, enlever le bloc abonnement », « manque les mois dans paiement », « icone du bloc paiement … garder celui d'abonnement », « l'icone paiement était juste il fallait changer dans le lien
  paiement d'un pack » (humain, chat du 2026-12-17).
- **Décision** : sur la page « Abonnement » d'un partenaire, les lignes « Référence » et « Paiement » (les indications
  en texte) deviennent un lien « Paiement », comme sur la page d'un pack : sa formule en deuxième ligne (« 3 mois · 5 000 FCFA ») ;
  il ouvre un panneau, à la hauteur de son contenu, avec « Abonnement » (« 3 mois · 5 000 FCFA »), la référence, le
  statut et comment payer. L'icône de billets (`banknote` / `payments`), la même sur la page d'un pack (son « Paiement »
  passe de la carte à ces billets sur iOS). Gratuit : « 6 mois · Gratuit », sans lien. La ligne
  « Abonnement » est retirée : sa formule est dans le panneau de « Paiement ».
- **Mécanisme** : `PartnerSpaceMenu::subscription()`, `PackSpaceMenu::page()` (icône) ; le formulaire du pack `subscription.pack.payment`
  (`PackPaymentForm`), sur le pack du partenaire, sa première ligne « Abonnement » au lieu de « Pack ».
- **Portée** : serveur seulement ; test `SubscriptionTest`.
- **Tranché par** : humain.
