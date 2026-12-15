# `2026-12-14` — « Prendre ce pack » dans un panneau, pas une alerte

- **Type** : décision
- **Question posée** : toucher une formule de « Tarifs » ouvrait une alerte de confirmation.
- **Réponse de l'humain** : « le clic sur le pack ne doit pas s'ouvrir dans une alerte mais dans un panel avec hauteur
  adaptée ».
- **Ce qui est retenu** : une formule que le compte peut acheter ouvre le formulaire `subscription.pack.buy`
  (`PackBuyForm`) dans un panneau (`opens_in: sheet`) à la hauteur de son contenu (`fit_content`), centré : « Pack 5
  offres », son prix par mois (ou « Essai gratuit pendant 6 mois »), ce qui suit (le paiement, ou « Il démarre
  aujourd'hui. »), le bouton « Prendre ce pack » ou « Activer l'essai gratuit » ; envoyé, le panneau se ferme et le
  message s'affiche. Une formule qu'il ne peut pas acheter n'est pas touchable, et son formulaire est introuvable.
- **Motif** : demande de l'humain ; capacités déjà connues de l'app (panneau ouvert par une carte, hauteur adaptée).
- **Portée** : « Tarifs » des offres.
- **Corollaires** : aucune modification de l'app.
