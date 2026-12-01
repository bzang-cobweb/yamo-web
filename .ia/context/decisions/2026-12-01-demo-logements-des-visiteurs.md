# `2026-12-01` — Démo : des logements de chaque type pour les visiteurs 2 et 3

- **Type** : décision
- **Complète** : 2026-11-21-demo-logement-autre-membre.md, 2026-11-21-demo-autre-membre-location-colocation.md
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « dans la base locale, ajouter des logements de chaque
  type qui ne sont pas d'awa ngono », puis, pour les garder : « Oui, au seeder ».
- **Ce qui est retenu** : `DemoSeeder::visitorOffers` (liste `VISITOR_OFFERS`) donne quatre logements publiés, avec
  deux photos chacun, à chacun des visiteurs 2 et 3, rendus identifiés pour que leurs offres soient visibles :
  - visiteur 2, Bastos (Yaoundé) : maison au mois, maison meublée, studio au mois, chambre en colocation ;
  - visiteur 3, Bonapriso (Douala) : appartement meublé, appartement au mois, studio meublé, maison au mois.
  Avec ceux du premier visiteur, chaque type de bien (appartement, maison, studio, chambre) et chaque type de location
  qui lui va existent hors du compte de démonstration. Une adresse par visiteur ; salles de bain et coordonnées comme
  pour les autres logements. Rejouable : un logement n'est créé qu'une fois (même titre). Titres, prix et détails :
  décidés seul.
- **Motif** : la demande ; voir, chercher, mettre en favori et demander chaque type de logement depuis le compte de
  démonstration.
- **Portée** : `database/seeders/DemoSeeder.php`, `tests/Feature/DemoSeederTest.php`. Appliqué à la base locale.
- **Tranché par** : l'humain (demande dans le chat)
