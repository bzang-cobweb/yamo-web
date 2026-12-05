# `2026-12-05` — L'étape « Informations » d'une offre : la langue de saisie en tête, chaque bloc dans un panneau

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05, après une liste servie des blocs puis une page de langues
  avant elle : « dans édition de l'offre, informations est traduisible », puis « non ajouter un sélecteur de langue
  comme dans présentation ».
- **Ce qui est retenu** :
  - dans « Informations » de la page d'une offre, l'étape des blocs d'informations ouvre son formulaire, comme
    « Présentation » : « Langue de saisie » en tête (décision 2026-12-05-etape-langue-en-tete), puis les blocs, chacun
    dans un panneau à la hauteur de son contenu (décision 2026-12-05-repeater-en-panneau) ; enregistrée dans une
    langue, l'étape garde les autres langues de chaque bloc ;
  - plus de liste servie des blocs ni de page de langues : retirées avant d'être commitées ;
  - en deuxième ligne des liens d'« Informations » : la description du champ pour les blocs, le nombre de photos pour
    « Photos », les champs de l'étape sinon.
- **Portée** : `OfferSpaceMenu::information()`, traductions, `OfferSpaceApiTest`. Le panneau d'un bloc demande la
  nouvelle version de l'app (décision 2026-12-05-repeater-en-panneau) ; sans elle, les blocs s'ouvrent sur place.
