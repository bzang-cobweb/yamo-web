# `2026-12-06` — « Transaction » à la place de « Type d'offre »

Complète : 2026-12-06-vente-type-offre.md (le libellé seulement)

- **Type** : décision
- **Question posée** : « faire des propositions pour changer le libellé type d'offre » — propositions : Annonce, Formule, Transaction, Proposé en, Mode / Usage ; réponse : « Transaction ».
- **Ce qui est retenu** : le champ `rental_type` (Location, Location meublée, Colocation, Vente) s'intitule « Transaction » (anglais « Transaction », allemand « Transaktion ») : formulaire de l'offre, filtres de la recherche, de « Mes réservations » et des notifications. Les messages « Une vente publiée reste une vente. » et « Une location publiée ne devient pas une vente. » ne changent pas.
- **Motif** : choix de l'humain ; se lit à côté de « Bien ».
- **Portée** : traductions `rental.php` et `booking.php` (fr, en, de), tests qui lisent le libellé.
- **Tranché par** : humain, 2026-12-06
