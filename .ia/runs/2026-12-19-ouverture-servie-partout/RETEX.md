# RETEX — ouverture servie partout

- Deux fois, un test a échoué juste après une modification puis est passé : la synchronisation mutagen de ddev
  retarde les fichiers. Règle candidate (projet) : attendre la synchronisation (`ddev mutagen sync`) avant de lire un
  échec de test fraîchement modifié.
- Deux fois, un test dépendait d'une valeur tirée au hasard par une fabrique (la langue du compte) : fixer la langue
  du lecteur dans les tests qui lisent des libellés.
- Règle ré-implémentée puis domiciliée : quatre ouvreurs divergents dans l'app → un seul, `openServed` ; côté serveur,
  la lecture d'un lien → `AppScreen::kind`.
