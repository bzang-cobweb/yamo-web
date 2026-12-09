# Retour d'expérience — Conversations séparées des notifications

## Ce qui s'est produit deux fois (règles candidates)

- **Un état lu dans une table qu'on va purger.** Le fil d'un partenaire (« a-t-il déjà un fil ? »), le drapeau
  « Modifiée » d'une demande, l'auteur « Administrateur » : trois lectures restées sur `notifications` après la
  bascule, que les tests ne voyaient pas, parce que les tests ne purgent rien. Règle candidate (projet) : quand une
  table devient purgeable, chercher toutes ses lectures et écrire un test qui la vide avant de rejouer l'action.
- **Un test vert sans la correction.** Le premier test d'« Administrateur » passait sans le correctif (il visait une
  étape qui avait un auteur). Règle candidate (marketplace, `bza-dev:qa-check` ou loi de preuve) : un test de
  régression se prouve en retirant la correction et en le voyant échouer.
- **Deux sessions dans la même copie de travail.** Une session de renommage écrivait dans les fichiers de ce chantier
  pendant le commit ; trois fichiers sont partis avec ses changements. Règle candidate (marketplace) : une session qui
  écrit du code dans un dépôt où une autre travaille prend un worktree.

## Règle ré-implémentée, règle domiciliée

- Domiciliée : le comptage des non lues vit dans `MessageService::write` (incrément atomique, destinataires gardés dans
  `recipients`) et se recalcule par `conversations:recount`, la même règle.
- Ré-implémentée : le « sujet de l'offre » (ses demandes et ses messages sur l'offre) existe deux fois, dans
  `Offer::aboutOffer` (valeur) et dans la sous-requête de `OfferListing` (colonne). À unifier si un troisième usage
  apparaît.

## Arbitrages de l'humain en cours de route

Remplacer la reprise par une remise à zéro ; vider notifications et conversations ; paginer ; compter les
conversations dans « Mes offres ».

## Suite : plus de table notifications (2026-12-09)

- **Tester au simulateur a trouvé ce que les tests ne voyaient pas** : le saut de position au chargement des messages
  précédents, deux fois (bouton puis défilement), et l'échec du correctif « à la main » pendant un défilement lancé.
  Règle candidate (projet) : tout ce qui touche au défilement se vérifie au simulateur, pas seulement en jest.
- **Un `sed` macOS sans `\b`** a laissé des renommages à moitié faits (fichiers déplacés, classes non renommées).
  Règle candidate (marketplace) : renommer un symbole avec `perl -pi` ou un script, jamais `sed '\b'` sous macOS.
- **Déléguer la réparation de 100 tests** à un agent « tests seulement, signaler les défauts du code » a fait remonter un
  vrai défaut (la demande lue deux fois) au lieu de le masquer.
