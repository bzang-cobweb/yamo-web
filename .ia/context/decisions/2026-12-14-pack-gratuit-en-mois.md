# `2026-12-14` — Un pack d'offres à 0 dit ses mois

- **Type** : décision
- **Question posée** : (demandes successives) « un champ pour indiquer combien de mois d'essai » puis « non annuler on
  va plutot ajouter un pack à 0 et on peut indiquer les mois », « meme le pack gratuit reste en mois », « et une seule
  fois par compte », « non tenir compter de la case une seule fois ».
- **Réponse de l'humain** : ces messages.
- **Ce qui est retenu** : pas de champ d'essai. Un pack d'offres payant dure un mois (décision
  2026-12-14-packs-mensuels) ; un pack à 0 a une durée en mois, réglable au back-office (le champ « Durée » réapparaît
  pour une offre quand le prix est 0). Il est proposé comme les autres ; « Essai gratuit pendant 3 mois » (renommé à la demande de l'humain : « renommer: essai gratuit pendant x mois ») sur « Tarifs » et
  dans « Prolonger ». Une seule fois par compte seulement si sa case « Une seule fois » est cochée (lue par compte pour
  les offres, décision 2026-12-14-packs-choix-de-mise-en-oeuvre). La formule gratuite d'office prend le pack à 0 le plus
  long.
- **Motif** : offrir une période d'essai sans mécanisme nouveau.
- **Portée** : `Subscription::scopeOfferedFor` (packs d'un mois ou à 0), `SubscriptionForm` (durée visible à 0),
  `Subscription::perMonthLabel`.
- **Corollaires** : complète la décision 2026-12-14-packs-mensuels.
- **Tranché par** : l'humain
