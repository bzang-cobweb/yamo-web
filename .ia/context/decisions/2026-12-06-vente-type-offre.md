# `2026-12-06` — « Vente », une valeur du type d'offre

Remplace : 2026-12-06-louer-vendre-obligatoire.md, 2026-12-06-louer-vendre-fige-apres-publication.md, 2026-12-06-louer-vendre-lecture-seule.md
Remplace (en partie) : 2026-12-06-contrat-vente.md (le champ « Louer / Vendre » et le filtre « Je cherche à »), 2026-12-06-vente-mecanique.md

- **Type** : décision
- **Question posée** : « au lieu d'ajouter un nouveau champ (louer ou vendre), est-ce que ce n'est pas plus simple de rajouter un type de location "vente" et renommer type de location ? » — réponse : « Oui, fusionner ».
- **Ce qui est retenu** :
  - plus de champ `transaction` : « Type d'offre » (ex-« Type de location », `rental_type`) a quatre valeurs, Location, Location meublée, Colocation, Vente ; un terrain : Location ou Vente ;
  - tout ce qui dépendait de « Louer ou vendre » dépend du type d'offre : prix de vente, « Négociable », titre foncier (vente et terrain), étapes « Prix » et « Règles », règles et documents ; charges, caution, avance, disponibilité restent conditionnées aux types de location ;
  - recherche : plus de « Je cherche à » ; « Vente » est une puce du type d'offre, que suit le maximum du prix ;
  - titre composé : « Vente · Terrain · Yaoundé », le libellé du type ;
  - une offre publiée une fois ne passe plus de la location à la vente ni l'inverse : une vente garde son type en lecture seule (« Une vente publiée reste une vente. », valeur remise par le serveur) ; une location ne propose et n'accepte plus que les types de location (« Une location publiée ne devient pas une vente. ») ; jamais publiée : libre ;
  - migration `2026_12_16_100000_move_sale_into_rental_type` : `transaction = sale` devient `rental_type = sale`, la clé `transaction` est retirée.
- **Motif** : demande de l'humain ; un seul choix décide de tout, moins de conditions doubles, le titre composé et les filtres suivent sans cas particulier.
- **Portée** : `RentalTypeEnum` (SALE, `isSale`, `rentValues`), `TransactionEnum` supprimé, `RentalDomain`, `Domain::valuesOncePublished`, `OfferForm`, package `form` (`Field::onlyOptions`), `FiltersOffers`, `InviteReviewsCommand`, traductions, `DemoSeeder`, tests. L'app : rien (tout est servi). Recherche : cocher « Vente » avec un type de location mélange les prix ; laissé tel quel.
- **Tranché par** : humain, 2026-12-06
