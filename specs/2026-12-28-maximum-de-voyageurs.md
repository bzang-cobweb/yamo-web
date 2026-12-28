# 2026-12-28 — Un maximum de voyageurs par annonce

Validation : oui, par l'humain le 2026-12-28 (« Valider le contrat »).

Demande (chat du 2026-12-28) : « autres choses sur les réservations ? », puis « Préparer le contrat » pour le maximum de voyageurs par annonce,
puis « pas obligatoire ».

## Ce qui se passe aujourd'hui

- « Réserver » accepte de 1 à 20 voyageurs, pour toutes les annonces : un studio peut être demandé pour 20 personnes.
- L'annonceur ne peut dire nulle part combien de personnes il loge, sauf dans sa description. Il doit refuser la demande.

## Ce que je propose

### 1. L'annonceur le dit dans son annonce

- Un champ **« Voyageurs maximum »**, à l'étape « Caractéristiques », juste après les chambres. Aide : « Enfants compris. »
- Pour une location meublée seulement : les autres ne se réservent pas en séjour.
- **Facultatif**, de 1 à 20, sans valeur proposée. Laissé vide : rien ne s'affiche et la limite reste 20, comme aujourd'hui.
- Le même champ au back-office.

### 2. Le client le voit

- Sur la page de l'annonce, dans les caractéristiques : « Voyageurs maximum : 4 ».
- Dans « Réserver », sous « Voyageurs » : « 4 au maximum, enfants compris. »

### 3. « Réserver » refuse au-delà

- Dès « Continuer », sous le champ : « Ce logement accueille 4 voyageurs au maximum. » L'envoi le vérifie encore.
- Les visites ne changent pas : elles ne demandent pas le nombre de personnes.

### 4. « Modifier » suit ce qui valait à l'envoi

Comme le prix et l'annulation, le maximum est celui gardé par la réservation. Si l'annonceur le baisse ensuite, les réservations déjà envoyées
restent valables ; il peut encore refuser celles qui attendent sa réponse.

### 5. Les annonces déjà publiées

Rien ne change pour elles tant que l'annonceur ne remplit pas le champ.

## Comment

Sur le serveur seulement : pas de modification de l'app, pas de migration. Le champ se range avec les autres détails de l'annonce, comme la durée
minimum, et la réservation en garde déjà une copie.

## Critères de succès

1. Une location meublée s'enregistre avec ou sans maximum, mais pas avec 0 ou 21 ; une location non meublée, une colocation ou une vente n'a pas ce champ.
2. Avec un maximum de 4 : 4 voyageurs passent, 5 sont refusés dès « Continuer » et aussi à l'envoi direct, avec le message sous le champ.
3. La page de l'annonce et « Réserver » disent le maximum ; sans maximum, ils n'en disent rien et la limite reste 20.
4. Après une baisse du maximum, une réservation déjà envoyée se modifie encore avec son nombre de voyageurs.
5. Une visite s'envoie comme avant, y compris sur une annonce qui propose les deux.
6. Le champ existe au back-office, avec les mêmes règles.
7. Les textes existent en français, anglais et allemand.

## Ce que je laisse de côté

- **Un filtre « Voyageurs » dans la recherche** : utile quand la plupart des annonces auront leur maximum.
- **Un prix par voyageur supplémentaire** et **le nombre de lits** : deux autres sujets.
- **Inviter les annonceurs à le remplir** (la qualité de l'annonce, un rappel) : à voir si beaucoup le laissent vide.

## Ce que j'ai décidé seul

- Le maximum rejoint la liste de ce qui reste convenu à l'envoi (montants, annulation) : sans cela, une réservation encore ouverte aurait suivi
  l'annonce. Sans maximum à l'envoi, la limite de la réservation reste 20, même si l'annonceur en ajoute un ensuite.
- Au-delà du maximum, un seul message : celui de l'annonce.

## Ce qui a été fait

- Le champ `max_guests` de `RentalDomain`, rangé dans les détails de l'annonce ; l'aide et le refus dans `OfferBookingForm` ; textes en français,
  anglais et allemand. Back-office et page de l'annonce s'en servent sans code de plus.
- Tests : `OfferMaxGuestsTest`, `OfferApiTest`.
- Vu dans le simulateur : le maximum sur la page de l'annonce, l'aide et le refus de 5 voyageurs dans « Réserver ».
- Vérification indépendante : GO, sans écart bloquant.

## Ce que je n'ai pas vérifié

- Le champ à l'écran dans le formulaire d'annonce de l'app et au back-office : par les tests seulement.
- L'anglais et l'allemand à l'écran : par les tests seulement.

## Ce qui reste en suspens

- Rien.
