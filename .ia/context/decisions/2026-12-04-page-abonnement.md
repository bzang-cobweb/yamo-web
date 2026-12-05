Remplacée en partie par : 2026-12-05-page-offre.md
Remplacée en partie par : 2026-12-05-carte-partenaire-sans-modifier-abonnement.md

# `2026-12-04` — La page de l'abonnement d'une offre ou d'un partenaire

- **Type** : décision
- **Complète** : 2026-12-03-abonnements.md, 2026-12-04-formules-abonnement.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « une page de l'abonnement offre ou partenaire à laquelle
  on peut accéder à tout moment ».
- **Ce qui est retenu** : une liste servie, `subscription.history` (« Abonnement »), ouverte par « Abonnement » dans le
  menu de la carte de « Mes offres » et de « Mes partenaires », toujours, pour qui la gère (l'auteur, les
  administrateurs). En tête, le nom et la fin d'affichage (« Publiée jusqu'au … », « Plus affiché pour l'instant. ») ;
  une carte par abonnement pris, du plus récent : durée, montant (ou « Gratuit »), statut en pastille, « Référence … ·
  date » ; en attente, la référence à mettre en motif et les instructions de paiement du pays ; validé, la période
  obtenue ; refusé, le motif. Vide : un texte qui dit que la période gratuite court.
- **Motif** : retrouver à tout moment la référence, les instructions et l'historique, sans chercher la notification.
- **Portée** : web : `SubscriptionHistoryListing` (filtre caché `target`, « offer.3 »), `ExtendAction`, traductions ;
  test `SubscriptionTest`. Rien dans l'app (action de carte `list` + `filter`, déjà gérée).
- **Tranché par** : l'humain (demande) ; la forme de la page par Claude.
