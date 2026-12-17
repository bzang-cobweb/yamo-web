# `2026-12-17` — Page « Abonnement » d'un partenaire : les pastilles de sa page

- **Type** : décision
- **Question posée** : « mettre aussi ces pastilles dans abonnement » (humain, chat du 2026-12-17), après les pastilles de
  l'en-tête de la page d'un partenaire alignées sur sa carte.
- **Décision** : l'en-tête de la page « Abonnement » d'un partenaire porte les mêmes pastilles que sa page et sa carte :
  son affichage (« Expire dans 3 jours », « Affiché jusqu'au … », « Expiré le … »), ou sa validation tant qu'il n'est pas
  validé, puis « Paiement en attente » quand un abonnement attend son paiement. Le dernier abonnement refusé ajoute
  « Refusé ». Plus de pastille « Validé » de l'achat.
- **Remplace** : la pastille de statut de l'achat montré (décision 2026-12-17-page-abonnement-partenaire, pour la
  pastille) ; sans abonnement, son affichage seul (décision 2026-12-17-abonnement-partenaire-toujours-en-page).
- **Mécanisme** : `PartnerSpaceMenu::tags()`, partagé par `page()`, `subscription()` et `noSubscription()`.
- **Portée** : serveur seulement ; tests `SubscriptionTest`, `PartnerSpaceApiTest`.
- **Tranché par** : humain.
