# `2026-12-14` — « Ajouter une offre » : un sélecteur comme celui du pays

- **Type** : décision
- **Question posée** : —
- **Réponse de l'humain** : « le formulaire ajouter des offres ouvre directement le formulaire avec le sélecteur des
  offres », puis « je veux un champ sélecteur comme le sélecteur de pays ».
- **Ce qui est retenu** :
  - Le formulaire d'un pack (`PackAddForm`) a un seul champ : un choix multiple à rechercher (`multiselect`) qui
    s'ouvre dans la fenêtre du sélecteur, comme le pays de « Résidence », chaque offre avec sa photo et son adresse sous
    son titre, en gris, cherchée elle aussi (« mettre adresse en dessous du titre de l'offre dans le sélecteur ») ;
    plusieurs offres d'un coup (« pouvoir aussi sélectionner plusieurs »), cochées puis « Valider ». Mêmes règles : ses offres publiées ou en brouillon
    hors de tout pack, s'il a une place.
  - Les textes restent au pluriel : « Ajouter des offres », « Offres », « Choisir les offres », « Offres ajoutées au
    pack. ».
  - L'envoi (`POST /api/v1/subscription-packs/{pack}/offers`) accepte une offre ou une liste.
- **Motif** : demande de l'humain.
- **Portée** : l'ajout d'offres à un pack.
- **Corollaires** : app : la fenêtre du sélecteur (`OptionsModal`) sait le choix multiple (cases cochées, « Valider ») ;
  un choix multiple à rechercher ou en photos l'utilise (`MultiSelectField`), les autres gardent leur fenêtre à cases.
  Dans cette fenêtre, une option avec une photo a sa deuxième ligne sous son nom
  (`OptionsModal`) ; à côté, elle écrasait le titre (constaté dans le simulateur, « l'affichage de la 2eme ligne a fait
  planter l'affichage »). Sans photo, elle reste à droite (l'indicatif d'un pays). Nouvelle version de l'app nécessaire.
- **Essayé puis retiré** : ouvrir directement le sélecteur au toucher de « Ajouter des offres », puis n'afficher que lui
  sans formulaire (« afficher directement le selecteur », « annuler le formulaire ») ; retiré à la demande de l'humain
  (« revenir au formulaire ca ne marche pas comme ca ») : le formulaire, son champ qui ouvre le sélecteur, son bouton.
