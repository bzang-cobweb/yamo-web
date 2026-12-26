# 2026-12-26 — La note compte dans l'ordre des annonces

Validation : oui, par l'humain le 2026-12-26 (« Valider le contrat »), à partir de 3 avis.

Demande (chat du 2026-12-26) : « faut-il utiliser cette information et la note pour compléter l'ordre des annonces ? » (« cette
information » : les absences), puis « Préparer le contrat », puis « utiliser la
note que dans les recherches de meublés ça fait sens non ? ».

## Ce qui se passe aujourd'hui

| Où | L'ordre |
|---|---|
| La recherche | « À la une », puis « En vedette », puis les autres, de la plus récente à la plus ancienne |
| Accueil, « À la une » | les annonces « À la une » ; les places restantes vont aux meilleures moyennes |
| Accueil, carrousel d'une région | les annonces « En vedette », puis un tirage au hasard parmi les 200 plus récentes |
| Les annonces d'un membre ou d'un partenaire | de la plus récente à la plus ancienne |

- Dans la recherche, une bonne annonce descend simplement parce qu'elle est ancienne.
- Dans « À la une », une annonce avec un seul avis à 5 passe devant une autre à 4,8 avec 40 avis.

## Ce que je propose

### 1. Un score, qui dépend de la note et du nombre d'avis

- **À partir de 3 avis**, la note compte. Avant, elle est ignorée : un seul avis, bon ou mauvais, ne change rien.
- **Moins il y a d'avis, plus le score reste proche de 4**, la note de départ de toute annonce : on fait comme si elle avait déjà
  5 avis à 4.
- **Une annonce publiée depuis moins de 30 jours** a un petit avantage (0,3), pour être vue et recevoir ses premiers avis.
- **À score égal**, la plus récente d'abord, comme aujourd'hui.

| Exemple | Score |
|---|---|
| 40 avis, 4,8 de moyenne | 4,71 |
| 10 avis, 5 de moyenne | 4,67 |
| 3 avis, 5 de moyenne | 4,38 |
| nouvelle, sans avis | 4,30 |
| plus de 30 jours, sans avis, ou 1 ou 2 avis | 4,00 |
| 3 avis, 3 de moyenne | 3,63 |
| 20 avis, 3 de moyenne | 3,20 |

Tant qu'aucune annonce n'a 3 avis, la recherche reste dans l'ordre d'aujourd'hui, à un détail près : une annonce créée il y a longtemps mais
publiée depuis moins de 30 jours remonte avec les nouvelles.

### 2. Où il s'applique

- **La recherche de locations meublées** : quand le filtre « Location meublée » est choisi, seul. Après « À la une » et « En vedette », qui
  restent en tête : ce qui est payé ne change pas.
- **Toute autre recherche** (sans type choisi, plusieurs types, location au mois, colocation, vente) : par date, comme aujourd'hui.
- **« À la une » de l'accueil** : pour les places restantes seulement, à la place de la moyenne simple
  qui les choisit déjà aujourd'hui.
- **Pas ailleurs** : le carrousel d'une région reste un tirage au hasard, qui donne sa chance à chacun ; les annonces d'un membre ou d'un
  partenaire restent de la plus récente à la plus ancienne.

### 3. Les absences ne comptent pas

- Elles concernent l'annonceur et feraient descendre toutes ses annonces d'un coup.
- Elles partent de la parole d'un membre : un concurrent aurait intérêt à en déclarer de fausses.
- Le client les lit déjà dans « Réserver », et l'équipe les voit dans « Mesures ».

### 4. Ce qui est dit aux membres

- Rien de nouveau à l'écran : ni score affiché, ni pastille.
- Une phrase dans les conditions d'utilisation, à relire par le juriste : les annonces mises en avant d'abord, puis les plus récentes ; pour
  les locations meublées, aussi selon leurs avis.

### Pourquoi les meublés seulement

Seuls les **séjours**, donc les locations meublées, reçoivent des avis. Une location au mois, une colocation ou une vente n'en aura jamais : les
classer avec les autres les ferait passer derrière des meublés bien notés, sans qu'elles y puissent rien.

En contrepartie, un membre qui cherche sans choisir de type ne profite pas des notes dans l'ordre ; il les lit sur les cartes.

## Comment

- Une colonne de plus sur `offers`, avec un index : le score, enregistré. Migration additive.
- Recalculé à chaque avis publié, changé ou retiré, au même endroit que la moyenne (`Offer::refreshReviewSummary`), à la publication, et chaque nuit
  par la commande qui recalcule déjà les moyennes, pour la fin des 30 jours.
- Les nombres (3 avis, 5 avis à 4, 30 jours, 0,3) sont dans le code, à un seul endroit ; pas de réglage au back-office.
- Rien à changer dans l'app mobile.

## Critères de succès

- Sans aucune annonce à 3 avis, l'ordre de la recherche est celui d'aujourd'hui pour des annonces publiées dans l'ordre où elles ont été créées.
- Une recherche sans type, avec plusieurs types, ou d'un autre type que « Location meublée » garde exactement l'ordre d'aujourd'hui, quelles que
  soient les notes.
- « À la une » et « En vedette » restent en tête, dans le même ordre qu'aujourd'hui, quelles que soient les notes.
- Parmi les meublés, 40 avis à 4,8 passent devant 3 avis à 5, qui passent devant une annonce sans avis ; 20 avis à 3 passent derrière elle.
- Un ou deux avis, même à 1, ne changent pas la place d'une annonce.
- Une annonce perd son avantage après 30 jours, sans que personne n'y touche ; la remettre en brouillon puis la republier ne le rend pas.
- Un avis retiré par Stay ne compte plus aussitôt.
- En faisant défiler la recherche, aucune annonce n'est montrée deux fois ni oubliée quand rien ne change entre deux pages.
- Les absences d'un annonceur ne changent la place d'aucune de ses annonces.
- L'ordre est le même sur SQLite et sur MariaDB, et la recherche ne fait pas de requête de plus.

## À valider

**À partir de 3 avis** (recommandé). Autre choix : dès le premier avis, plus réactif mais un seul avis suffit alors à faire monter ou
descendre.

Sans autre précision, « Valider le contrat » retient 3 avis.

Retenu à la suite de la question de l'humain le 2026-12-26 : la note ne sert que dans les recherches de meublés.

## Ce que je laisse de côté

- Un choix de tri par le membre (« Mieux notées », « Prix »). Utile, mais c'est un autre sujet.
- La distance, le prix, la rapidité de réponse, le nombre de vues ou de favoris.
- Copier une annonce puis supprimer l'ancienne pour retrouver l'avantage de 30 jours : possible, mais ses avis sont perdus.

## Ce que j'ai décidé seul

- Le score est enregistré en millièmes, en nombre entier (4,71 = 4711) : le tri et le défilement comparent des valeurs exactes.
- La commande de nuit reprend les annonces dont les 30 jours ont pris fin dans les quatre derniers jours : une nuit manquée se rattrape. Au-delà,
  `review:refresh-summaries --all`, qui recalcule maintenant toutes les annonces déjà publiées.
- L'avantage finit donc la nuit qui suit le trentième jour, pas à l'heure près.
- « Location meublée seule » se décide dans le domaine (`Domain::ranksByReviews`) : la recherche ne connaît pas les types de location.
- Une annonce copiée repart sans le score de l'originale.
- Trois tests existants ont été adaptés : deux de l'accueil décrivaient la moyenne simple dès le premier avis ; un troisième rejoue une ancienne
  migration et doit d'abord défaire la nouvelle.

## Ce qui a été fait

- Le score (`Modules/Offer/app/Support/OfferRank.php`), sa colonne et son index, posés aussi sur les annonces existantes.
- Le tri de la recherche et des places restantes d'« À la une ».
- Les conditions d'utilisation (« L'ordre des annonces », en français, anglais et allemand), à relire par le juriste.
- La documentation : `docs/ordre-des-annonces.md`, liée depuis la principale, et `docs/packs.md`.
- Les tests : `OfferRankApiTest`. Sur MariaDB, avec des notes d'essai défaites ensuite : même ordre, aucun doublon en défilant.
- La vérification indépendante a donné GO ; elle a fait compléter les conditions (les places libres d'« À la une » suivent aussi le score).

## Ce que je n'ai pas vérifié

- L'écran de recherche dans l'app : l'ordre a été lu dans la réponse du serveur, que l'app affiche telle quelle.
- La vitesse avec des milliers d'annonces : avec une région choisie, la base part des adresses et n'utilise pas l'index du score.

## Ce qui reste en suspens

- La relecture des conditions par le juriste.
