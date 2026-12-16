# `2026-12-15` — Dans un pack, le lien « Pack » ouvre toujours « Choisir un pack »

- **Type** : décision
- **Question posée** : « quand on clic sur le lien pack d'une offre : si l'offre a déjà un pack on affiche toujours
  choisir un pack même s'il n'y plus de place » (humain, chat du 2026-12-15).
- **Décision** : sur la page d'une offre déjà dans un pack, le lien « Pack » ouvre toujours « Choisir un pack » en
  panneau, son pack actuel en premier et coché, suivi des autres packs où elle peut entrer (en cours ou en attente de
  paiement, avec une place, décision 2026-12-15-choisir-un-pack-en-attente-de-paiement) ; s'il n'y en a aucun, son pack
  seul. Le laisser coché ne change rien. Hors pack, inchangé : « Choisir un pack » si un pack a une place, sinon
  « Packs ». Le bouton du bas reste réservé aux offres hors pack.
- **Révision** (2026-12-16) : « afficher le bouton ajouter au pack seulement quand c'est nécessaire », puis « on ne
  l'envoie pas simplement dans la resource si on est capable de savoir s'il est possible de choisir un autre pack » :
  dans un pack, sans autre pack où passer, le formulaire est servi sans bouton (`SubscriptionExtendForm::hidesSubmit()`,
  `submit.hidden`) ; avec un autre pack possible, « Ajouter au pack » reste. Serveur seulement, aucun changement d'app.
- **Remplace** : « dans un pack, sans autre pack avec une place : Tarifs » (décision 2026-12-15-page-offre-lien-pack-choisir).
- **Mécanisme** : `OfferSpaceMenu` (cible du lien « Pack ») et `SubscriptionService::packChoicesFor()` (son pack même
  sans autre choix) ; `ExtendAction::record()` inchangé, il sert aussi les fils d'abonnement.
- **Portée** : serveur seulement ; tests `SubscriptionPackTest`, `PackPurchaseTest`, `OfferSpaceApiTest`.
- **Tranché par** : humain.
