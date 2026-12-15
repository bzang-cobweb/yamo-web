# `2026-12-15` — « Choisir un pack » : le nom du pack dans chaque choix

- **Type** : décision
- **Question posée** : « choisir un pack, ajouter le nom du pack dans la radio button » (humain, chat du 2026-12-15).
- **Décision** : dans le formulaire « Choisir un pack » d'une offre, chaque choix porte le nom du pack en libellé
  (« Essos ») ; en deuxième ligne, sa taille (« Pack 10 offres »), son prix par mois (« ajouter aussi le prix » :
  « 2 000 FCFA / mois », « Gratuit »), ses places libres et son échéance. Un pack sans nom garde « Pack 10 offres » en
  libellé, son prix et ses places libres dessous. « Ajouter à mon pack de N offres » disparaît (le bouton
  dit déjà « Ajouter au pack ») : `SubscriptionPack::joinLabel` et la clé `pack.join` sont retirés.
- **Motif** : la demande ; le nom distingue les packs quand le compte en a plusieurs.
- **Portée** : serveur seulement — `SubscriptionExtendForm`, `SubscriptionPack`, traductions fr/en/de,
  `SubscriptionPackTest`.
- **Tranché par** : humain.
