# `2026-12-02` — « Mes offres » : cinq filtres, la recherche gardée

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « est-ce que les filtres dans mes offres sont
  pertinents ? » ; recommandation (garder ce qui organise le travail d'un propriétaire) ; discussion sur le type de
  location (séjours ou visites) et le type de bien (avec « terrain » et « achat » à venir) ; réponse : « oui, fais-le
  avec les quatre filtres mais gardes aussi le filtre region », puis « non ne pas retire la recherche ».
- **Ce qui est retenu** : `OfferListing` (`offer.mine`) sert, dans cet ordre : statut de l'offre, demandes (statut de
  ses demandes), région, type de bien, type de location. Les autres filtres de la Recherche (ville, prix, chambres,
  salles de bain, équipements, autres filtres du domaine) ne sont plus servis. La recherche (titre, toutes langues)
  reste.
- **Corollaires** : un nouveau type de bien (« terrain ») ou de location (« achat », une vente vue du propriétaire)
  ajouté au domaine apparaîtra dans ces filtres sans autre changement ; l'ajout lui-même est un chantier à part (champs
  propres à chaque type, prix total, demandes sans calendrier, libellé « Type de location » à revoir).
- **Motif** : la demande.
- **Portée** : web (`OfferListing`, `BookingApiTest`).
- **Tranché par** : l'humain (choix dans le chat)
