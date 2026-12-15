# `2026-12-15` — « Informations » d'une offre : la progression d'abord

- **Type** : décision
- **Question posée** : « page informations afficher d'abord la progression » (humain, chat du 2026-12-15).
- **Décision** : la page « Informations » d'une offre (`offer.{id}.info`) commence par sa progression : une barre seule,
  de la largeur des liens dessous, sans titre ni ligne (« ne pas passer le titre et le sous titre de la progression »),
  le pourcentage écrit dedans, en blanc, centré dans la partie remplie (« 60 % », au format de la langue) ; couleur de
  l'app, verte une fois complète. Ce qui manque reste sous chaque étape. Sur trois propositions (texte seul, étapes
  cochées, barre), l'humain a retenu la barre (« proposer une meilleure progression » → « Option 3 (barre) »).
- **Capacité de l'app** : l'en-tête servi d'un sous-menu peut n'avoir pas de titre, et accepte `progress` (`value` de 0 à 1, `label` écrit dans la
  barre, `tone` : `primary` ou une
  couleur de pastille), dessiné par `ProgressBar`, de la largeur des liens dessous ; générique, tout sous-menu peut le servir. Ajout côté app accepté par
  l'humain (règle serveur-d'abord) ; l'app n'est pas encore déployée.
- **Motif** : la demande.
- **Portée** : serveur — `OfferSpaceMenu::information()`, `OfferSpaceApiTest` ; app — `ProgressBar`, `ProfileSubMenuScreen`, type `ProfileSubMenuHeader`, leur test. Mêmes vérifications que la
  ligne d'« Informations » sur la page de l'offre (décision 2026-12-11-qualite-de-l-annonce).
- **Tranché par** : humain.
- **Corollaire** (« lien informations mettre juste le texte sur le pourcentage dans la 2eme ligne ») : sur la page de
  l'offre, la ligne grise du lien « Informations » ne garde que « Annonce complète à 60 % », sans la première chose qui
  manque ; complète, la description habituelle (`OfferSpaceMenu::quality()`, `OfferQualityTest`).
