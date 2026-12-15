# `2026-12-15` — « Choisir un pack » : la liste de « Ajouter des offres »

- **Type** : décision
- **Question posée** : « utiliser ce genre de formulaire pour choisir un pack » (humain, chat du 2026-12-15, après le
  formulaire « Ajouter des offres »).
- **Décision** :
  - « Choisir un pack » d'une offre n'est plus en cartes à bouton radio : ses packs sont dans la liste du panneau, comme
    « Ajouter des offres » (recherche, lignes à cocher, coche à droite), un seul choix (`multiselect`, `inList`,
    `maxSelected(1)`), son pack actuel coché d'office.
  - Le nom d'un pack ; dessous, ses offres sur ses places et sa fin (« indiquer la date dans les options », « mettre
    plutôt dans la 2e ligne x/y offres », « remplace pack x offres », « oui, retirer le prix ») : « 2/10 offres ·
    jusqu'au 14 juin 2027 ». Plus de « Pack 10 offres », que « 2/10 offres » dit déjà ; plus de prix : le pack est déjà
    payé, y entrer ne coûte rien. Ce qui aide à choisir : le pack, sa place, la fin d'affichage que l'offre prendra. Essayé puis annulé : « Essos
    (2/10) » dans le nom. L'app montre
    cette ligne sur deux lignes au plus (`OptionsList`), pour toutes ses listes.
  - En tête : « Choisir un pack » dans la barre ; le nom de l'offre en titre du formulaire, son adresse dessous
    (« mettre l'adresse »), centrés ; ni titre composé ni note (« formulaire choisir un pack enlever la note », « oui, juste le nom de l'offre »,
    « centrer titre et sous titre formulaire »). Essayé puis annulé (« annuler », « Revenir à la barre titrée ») : une
    barre sans titre, « Choisir un pack » en titre du formulaire et le nom de l'offre en sous-titre. Le pack actuel est
    déjà coché dans la liste ; le nom de l'offre reste pour savoir de laquelle il s'agit depuis un fil ou un historique.
    Les formules d'un partenaire et d'un pack gardent leur sous-titre et leur note.
  - Le panneau, à la hauteur maximale (« formulaire choisir un pack panel à la hauteur maximale ») ; les formules d'un
    partenaire et d'un pack restent à la hauteur de leur contenu.
  - Le choix arrive en liste d'un élément ; `SubscriptionService::choose` le lit.
  - App : une liste à un seul choix (`max_selected: 1`) remplace le choix au toucher d'une autre ligne, sans rien griser ;
    au-delà d'un, inchangé. Changement générique côté app, accordé par la demande (règle serveur d'abord).
  - Les formules d'un partenaire et d'un pack (prolonger) restent en cartes.
  - App, la sélection bien visible (« la sélection n'est pas très visible ») : dans ces listes (`OptionsList`, donc aussi
    « Ajouter des offres »), une ligne cochée a une bordure et un fond violets ; chaque ligne a à droite un rond (un seul
    choix) ou un carré (plusieurs), plein et violet avec une coche blanche une fois cochée.
  - La recherche d'une liste du panneau ne s'affiche qu'à partir d'un nombre d'options servi (`Field::searchFrom()`,
    `search_from`), 10 par défaut (`Field::SEARCH_FROM`, et `SEARCH_FROM` dans l'app sans valeur servie) (« la
    recherche ne s'affiche qu'à partir d'un certain nombre d'options passé en paramètre par défaut 10 »). Vaut aussi
    pour « Ajouter des offres ».
  - Chaque option de ces listes a une bordure grise, violette une fois cochée, et un espace entre elles (« mettre les
    bordures aux options »).
- **Motif** : la demande.
- **Portée** : serveur — `Field` (paquet form : `searchFrom`), `SubscriptionExtendForm`, `SubscriptionService::choose`, `PackPurchaseTest`,
  `SubscriptionPackTest` ; app — `OptionsList` (choix unique, deux lignes, sélection visible), `OptionalChoice.test`.
- **Tranché par** : humain.
