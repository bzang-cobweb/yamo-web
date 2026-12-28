# 2026-12-28 — Chercher une location meublée par dates

Validation : oui, par l'humain le 2026-12-28 (« Valider le contrat »), avec la modification de l'app.

Demande (chat du 2026-12-28) : « autres choses pour les réservations ? », « quand afficher les champs dates ? », « Préparer le contrat », puis
« ne pas faire un filtre voyageur ».

## Ce qui se passe aujourd'hui

- La recherche se filtre par région, bien, type de location, prix, chambres, salles de bain, équipements et règles, mais pas par dates de séjour.
- Pour savoir si un meublé est libre, le client ouvre chaque annonce, puis « Réserver ».
- « Disponible dès le » existe, mais pour les locations non meublées seulement.

## Ce que je propose

### 1. Deux filtres de plus : « Arrivée » et « Départ »

- Ils s'affichent quand **« Location meublée » est le seul type de location choisi**, juste sous ce choix, à la place de « Disponible dès le ».
- Un autre type choisi, plusieurs, ou aucun : ils sont cachés et ne filtrent plus.
- Dans la recherche et dans les annonces d'un autre membre. Pas dans « Mes annonces ».

### 2. Les dates vont ensemble

- L'arrivée se choisit à partir de demain ; le départ, après l'arrivée. Le calendrier du départ s'ouvre sur le mois de l'arrivée.
- Une seule des deux dates remplie : « Appliquer les filtres » demande l'autre, sous son champ, et n'applique rien.
- Une arrivée changée après le départ choisi : le départ est à choisir de nouveau.

### 3. Ce qui reste dans les résultats

Avec des dates, une annonce reste seulement si on peut la demander à ces dates, selon les règles de « Réserver » :

- aucun séjour accepté ni jour bloqué dessus ; on peut arriver le jour où un autre client part ;
- sa durée minimum est respectée ;
- une demande encore en attente ne retire pas l'annonce : une autre demande reste possible.

### 4. Les annonceurs qui cachent leurs dates occupées

Leur annonce est retirée aussi quand elle est prise : la montrer mènerait à un refus. On peut donc en déduire qu'elle est prise, comme
« Continuer » le dit déjà dans « Réserver ».

### 5. Le reste ne change pas

L'ordre des résultats, les annonces sponsorisées, les autres filtres et l'accueil. Une annonce sponsorisée doit elle aussi être libre pour rester.

## Comment

- **Serveur** : les deux filtres du domaine « location », et une seule règle de disponibilité, partagée entre la recherche et « Réserver ». Une date
  invalide ou passée est ignorée, comme tout filtre invalide aujourd'hui.
- **App (modification à approuver avec ce contrat)** : le panneau des filtres ne sait pas encore lier deux dates. Il doit donner l'arrivée au
  calendrier du départ, et réclamer la date manquante. C'est générique : une autre liste pourra s'en servir.

Aucune migration.

## Critères de succès

1. Les deux champs apparaissent avec « Location meublée » seule, et disparaissent sans plus filtrer dès qu'on change de type.
2. Une annonce prise ou bloquée une seule nuit de la période disparaît ; libre, elle reste ; une arrivée le jour d'un départ est acceptée.
3. Une annonce dont la durée minimum dépasse le séjour cherché disparaît ; une demande en attente ne la retire pas.
4. Toute annonce trouvée avec des dates passe « Continuer » dans « Réserver » avec les mêmes dates, pour un client qui n'y a pas déjà une demande.
5. Une seule date ne s'applique pas et demande l'autre ; « Effacer les filtres » vide les deux.
6. Les résultats sont les mêmes sur la base des tests et sur MariaDB, sans une requête de plus par annonce.
7. Les textes existent en français, anglais et allemand.

## Ce que je laisse de côté

- **Un filtre « Voyageurs »** : écarté. Le maximum se lit sur la page de l'annonce, et « Réserver » refuse au-delà.
- **Reprendre les dates dans « Réserver »** quand on ouvre une annonce trouvée : la suite naturelle, mais elle touche la page de
  l'annonce et son formulaire. À faire juste après, si vous le voulez.
- **Le total du séjour sur les cartes** des résultats.
- **Des dates dans la barre de recherche de l'accueil**, sans choisir de type.

## Ce que j'ai décidé seul

- **« Effacer » sous une date choisie** dans le calendrier : sans lui, il fallait effacer tous les filtres pour retirer ses dates. C'est le lien
  qu'a déjà le champ date simple, mis en commun ; il ne paraît que pour une date facultative.
- L'arrivée effacée efface aussi le départ.
- Les dates vont jusqu'à un an, comme dans « Réserver ».
- L'aide sous « Départ » : « Les annonces libres à ces dates. »

## Ce qui a été fait

- Les filtres « Arrivée » et « Départ » de la recherche, pour « Location meublée » seule, en trois langues.
- La règle « libre à ces dates » n'est écrite qu'une fois (`OfferAvailability`) : « Réserver » et la recherche s'en servent.
- App : le panneau des filtres lie deux dates d'une période et demande celle qui manque.
- Sept tests côté serveur, un côté app.

**Écart avec le contrat** : les annonces d'un autre membre n'ont aucun panneau de filtres, contrairement à ce que j'avais écrit. Les dates sont donc
seulement dans la recherche.

## Ce que je n'ai pas vérifié

- Android : essayé dans le simulateur iPhone seulement.
- La vitesse avec beaucoup d'annonces : 48 dans la base locale.

## Ce qui reste en suspens

- Reprendre les dates dans « Réserver » quand on ouvre une annonce trouvée.
- App laissée ouverte jusqu'à ce que l'arrivée choisie soit passée : le serveur ignore ces dates, mais elles restent affichées dans les filtres.
- L'arrivée peut se choisir le dernier jour de l'année à venir, où plus aucun départ n'est possible ; « Réserver » a la même limite.

Vérification indépendante : GO, rien de bloquant (`.ia/runs/2026-12-28-recherche-par-dates/qa-check.md`). Un message qui restait affiché après
avoir effacé l'arrivée a été corrigé ensuite.
