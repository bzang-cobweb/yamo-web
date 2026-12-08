# `2026-12-08` — Le bouton « Laisser / Modifier mon avis » n'apparaît que si l'avis peut être donné

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « formulaire modifier mon avis ne fonctionne plus ».
- **Constat** : l'offre « Studio meublé à Bonanjo » était sortie de sa période d'affichage (fin le 2026-12-05). La règle
  2026-12-03-offre-hors-periode-fiche (« ses avis se lisent, on n'en donne pas », tranchée par l'humain) refuse alors
  l'avis, mais le bas de la page d'une demande montrait le bouton sans consulter ce droit : le formulaire répondait
  « This action is unauthorized ».
- **Ce qui est retenu** :
  - la règle de l'humain reste : hors période d'affichage, pas d'avis donné ni modifié ;
  - le bouton du bas de la page d'une demande (et de sa carte du calendrier) n'est posé que si `BookingPolicy::review`
    l'autorise ;
  - la démonstration redonne une période de 90 jours aux offres publiées de démo dont la période est échue, pour
    qu'elle reste utilisable en vieillissant.
- **Décidé seul** : ne pas lever la règle 2026-12-03 ; si l'humain veut qu'un séjour terminé se note même hors période,
  c'est une nouvelle décision.
- **Portée** : web (`BookingSpaceMenu::actions`, `DemoSeeder::displayPeriods`). Rien dans l'app.
- **Tranché par** : Claude, dans le cadre de la règle de l'humain
