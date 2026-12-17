# `2026-12-17` — Page d'un partenaire : « Abonnement » s'ouvre toujours en page

- **Type** : décision
- **Question posée** : « page partenaire lien abonnement doit maintenant toujours s'ouvrir dans une page », « même le
  formulaire », puis « revenir à la page abonnement même pour un abonnement existant » (humain, chat du 2026-12-17).
- **Décision** : pour qui gère l'abonnement (un administrateur du partenaire), le lien « Abonnement » de la page du
  partenaire ouvre toujours la page « Abonnement », plus jamais un panneau ni directement les formules (« Toujours la
  page d'abord », chat du 2026-12-17) :
  - un abonnement déjà pris : son détail et son statut (décision 2026-12-17-page-abonnement-partenaire) ;
  - aucun encore : son affichage en pastille, « Aucun abonnement pour l'instant » et à quoi il sert.
  En bas, « Choisir un abonnement » ou « Prolonger l'abonnement », quand c'est possible, ouvre les formules en page
  (`/profile/page/subscription.extend`), puis leur confirmation en page. Un compte qui ne le gère pas garde une ligne
  à lire.
- **Remplace** : « Abonnement » ouvre les formules en panneau (décision 2026-12-16-partenaire-choisir-un-abonnement,
  pour le lien seulement ; le formulaire et son étape de confirmation restent les mêmes).
- **Mécanisme** : `PartnerSpaceMenu::page()` (lien `menu`, boutons du bas vers `/profile/page/…`), `showsSubscription()`
  (administrateur, et validé ou déjà abonné), `subscription()` / `noSubscription()` ; clé
  `partner::partner.space.no_subscription`.
- **Portée** : serveur seulement ; test `PartnerSpaceApiTest`.
- **Tranché par** : humain.
