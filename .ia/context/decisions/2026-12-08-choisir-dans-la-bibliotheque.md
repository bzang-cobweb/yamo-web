# `2026-12-08` — Back-office : choisir un fichier dans la bibliothèque de médias ou le téléverser

- **Type** : décision
- **Question posée** : « faire en sorte qu'on puisse choisir un média existant ou téléverser quand on ajoute un fichier en backoffice ».
- **Réponse** : chaque champ de fichier du back-office (photos d'une offre, photo de profil d'un utilisateur, logo d'un partenaire) garde le téléversement et gagne un lien « Choisir dans la bibliothèque » (`Bza\MediaManager\Filament\Forms\PickFromLibrary`, posé par `->hintAction()`).
- **Motif** : réutiliser un fichier déjà rangé dans la bibliothèque sans le télécharger puis le renvoyer.
- **Portée** : formulaires Filament du back-office ; l'app mobile n'est pas touchée.
- **Corollaires** (orchestrateur, à valider) :
  - on choisit parmi les **fichiers de la bibliothèque** (dossiers du gestionnaire), pas parmi les médias des contenus : une photo d'une autre offre se duplique d'abord dans un dossier ;
  - le fichier choisi est **copié** dans le champ comme un téléversement : les règles du champ (types, taille, dimensions minimales) et son enregistrement (optimisation WebP, conversions, collection) s'appliquent ; la bibliothèque garde son fichier ; ça marche aussi à la création ;
  - ne sont proposés que les fichiers des dossiers où l'utilisateur a « Voir » **et** « Télécharger », et du type accepté par le champ ; sans fichier proposable, le lien n'apparaît pas ;
  - un champ à plusieurs fichiers ajoute les fichiers choisis (dans la limite du nombre maximal), un champ à un fichier remplace le sien ;
  - le choix se fait en **naviguant dans les dossiers** (demande de l'humain, même jour) : fil d'Ariane, dossiers avec leur nombre de fichiers, puis les fichiers en vignettes à cocher, et une recherche dans tous les dossiers ; seuls les dossiers menant à des fichiers proposables apparaissent ; l'arbre part une fois avec le champ (2000 fichiers au plus) et se parcourt dans le navigateur, sans aller-retour au serveur.
- **Tranché par** : humain (demande) ; orchestrateur (corollaires)

## Ajouts du même jour (demandes de l'humain)

- **Téléverser depuis le sélecteur** : un champ « Téléverser dans le dossier ouvert » ; les fichiers rejoignent d'abord la bibliothèque (dossier ouvert, droit « Ajouter » requis, jamais la racine), puis le champ. Les dossiers où l'on peut ajouter apparaissent même vides ; une ligne dit où iront les fichiers.
- **Dossier propre à chaque champ** (« fixer que le champ logo d'un partenaire se stocke dans medias/partenaires/logo ») : `PickFromLibrary::make('Partenaires/Logo')` ; le sélecteur s'ouvre et téléverse dans ce dossier, créé à l'ouverture s'il manque. Réglé aussi (orchestrateur) : photos d'une offre → `Offres/Photos`, photo de profil → `Utilisateurs/Photos de profil`.
- Le dossier par défaut ne vaut que pour les fichiers passés par le sélecteur : un fichier téléversé directement dans le champ (« Choisir un fichier ») ne va pas dans la bibliothèque. Confirmé par l'humain le 2026-12-09 (« sélecteur seulement ») : l'y copier aussi doublerait chaque fichier (l'original dans la bibliothèque, la copie optimisée sur la fiche) et remplirait la bibliothèque d'anciens logos.
