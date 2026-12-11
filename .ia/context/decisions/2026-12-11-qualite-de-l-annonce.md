# `2026-12-11` — La qualité de l'annonce, sur la page de l'offre

- **Type** : décision
- **Question posée** : point 2 des propositions pour « Mes offres », retenu par l'humain dans le chat le 2026-12-11
  (« tous les points en mode nuit excepte le 11 »).
- **Décision** : une annonce est jugée sur des critères du domaine (`Domain::qualityChecks`, aucun par défaut). Pour un
  logement : au moins 5 photos ; une description d'au moins 150 caractères (dans la langue de l'hôte) ; l'adresse ; pour
  un bien bâti, la surface et au moins un équipement. Sur la page de l'offre, sous « Informations », tant qu'il en
  manque : « Annonce complète à 60 % · <la première chose à faire> » (le pourcentage des critères remplis, arrondi
  vers le bas) ; complète, la deuxième ligne habituelle. Dans « Informations », sous chaque étape, ce qui lui manque à
  la place de la liste de ses champs (après le nombre de photos pour « Photos »).
- **Motif** : la demande ; les plateformes (Airbnb, Booking) mettent en avant ces mêmes manques. Pas d'écran ni de bloc
  nouveaux : les deuxièmes lignes servies suffisent, aucun changement de l'app.
- **Portée** : `Domain::qualityChecks`, `RentalDomain::qualityChecks` (`QUALITY_PHOTOS`, `QUALITY_DESCRIPTION`),
  `OfferSpaceMenu::quality` et la page « Informations » ; textes `offer::offer.quality.*` ; serveur seulement.
- **Corollaires** : la qualité ne change ni le classement dans les listes ni la publication (une annonce incomplète se
  publie comme avant).
- **Tranché par** : session de nuit (lecture retenue d'un point validé par l'humain).
