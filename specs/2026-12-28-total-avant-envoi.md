# 2026-12-28 — Le total d'un séjour, avant d'envoyer la réservation

Validation : oui, par l'humain le 2026-12-28 (« Valider le contrat »), avec la modification de l'app.

Demande (chat du 2026-12-28) : « autres choses sur les réservations ? », puis « Préparer le contrat » pour le total affiché avant l'envoi,
puis « il faut une autre step pour afficher le calcul » et « le bouton devient continuer ».

## Ce qui se passe aujourd'hui

- Sous la date de départ, « Réserver » dit : « 25 000 FCFA / jour · Caution : 100 000 FCFA. Total : prix × durée + caution, dans le détail
  une fois envoyée. » et, s'il y en a une, « Réduction : 10 % dès 7 jours. »
- Le client fait donc le calcul lui-même, réduction comprise. Le vrai total n'apparaît qu'après l'envoi, sur la page de la réservation.
- « Modifier » a un défaut de plus : il rappelle le prix **actuel** de l'annonce, alors que le total est recalculé au prix **figé** à l'envoi.
  Si l'annonceur a changé son prix entre-temps, le texte ne correspond pas au total.

La décision `2026-12-10-prix-des-reserver` avait laissé ce calcul de côté, parce qu'il demande une modification de l'app.

## Ce que je propose

### 1. Un séjour se réserve en deux étapes

**Étape 1, la demande** : l'arrivée, le départ, les voyageurs et le message, comme aujourd'hui. Le bouton devient « Continuer ».

**Étape 2, « Récapitulatif »** : rien à saisir, seulement à lire, puis « Envoyer la réservation ».

| | |
|---|---|
| Voyageurs | 2 |
| Arrivée | 4 janv. 2027 à partir de 14:00 |
| Départ | 11 janv. 2027 au plus tard à 10:00 |
| 7 jours × 25 000 FCFA | 175 000 FCFA |
| Réduction de 10 % | −17 500 FCFA |
| Caution | 100 000 FCFA |
| **Total** | **257 500 FCFA** |

- La flèche du haut revient à l'étape 1, sans rien perdre. Après un changement de date, « Continuer » refait le calcul.
- Sans réduction ou sans caution, la ligne n'apparaît pas.
- Le total comprend la caution, comme aujourd'hui sur la page de la réservation : c'est le même chiffre aux deux endroits.
- Pas de « Étape 1 sur 2 » : le bouton et la flèche suffisent, et une visite n'a qu'une étape.
- Une annonce sans prix, ou un total à 0 : pas de seconde étape, l'envoi se fait comme aujourd'hui.

### 2. Des dates déjà prises sont refusées dès l'étape 1

« Continuer » vérifie les dates. Aujourd'hui, des dates prises ne sont refusées qu'à l'envoi : sans ce contrôle, le client lirait un
total pour un séjour impossible. L'envoi vérifie toujours une seconde fois.

### 3. Le texte sous la date de départ est raccourci

« 25 000 FCFA / jour · Caution : 100 000 FCFA. » La formule du total disparaît. La durée minimum et la réduction restent dites : elles
aident à choisir les dates.

### 4. « Modifier » aussi

Les deux mêmes étapes, avec « Enregistrer » à la seconde, au prix figé à l'envoi. Le texte sous la date rappelle ce même prix figé.

### 5. Les visites ne changent pas

Une seule étape, et « Envoyer la réservation » tout de suite. Quand une annonce propose les deux, le bouton suit le choix « Séjour » ou
« Visite ».

## Comment

**Le serveur calcule, l'app affiche.** Les formulaires à étapes existent déjà (publier une annonce, prendre un pack) : le serveur vérifie une étape
avant que l'app montre la suivante. Aujourd'hui, il répond seulement que l'étape est valable.

- **Serveur, formulaires** : la réponse à une étape peut porter des lignes à lire (libellé, valeur, en gras ou non), déjà écrites dans la langue du
  membre. Même point d'API, mêmes droits, rien n'est enregistré.
- **Serveur, réservations** : un seul calcul du total, caution comprise, pour l'étape 2, l'envoi, la modification et la page de la réservation.
- **App (modification à approuver avec ce contrat)** : afficher ces lignes en tête de l'étape suivante. Elle ne connaît ni prix ni réduction ;
  tout autre formulaire à étapes pourra s'en servir.
- **Sans réseau** : l'étape 2 ne s'ouvre pas et le message habituel s'affiche ; sans réseau, l'envoi est impossible de toute façon.

Aucune migration.

## Critères de succès

1. Le total lu à l'étape 2 est celui de la page de la réservation après l'envoi : sans réduction, à la semaine, au mois, avec et sans caution.
2. Revenir, changer une date et avancer de nouveau montre le nouveau total, jamais l'ancien.
3. Des dates prises, trop courtes ou à l'envers ne mènent pas à l'étape 2 : l'erreur s'affiche sous la date.
4. En modifiant une réservation dont l'annonce a changé de prix, le total et le texte suivent le prix figé.
5. Une visite s'envoie en une étape, y compris sur une annonce qui propose les deux.
6. Un membre qui ne peut pas ouvrir le formulaire ne peut pas non plus obtenir ce calcul.
7. Les autres formulaires à étapes (annonce, pack, partenaire) se comportent comme avant.
8. Les textes existent en français, anglais et allemand, et se lisent en entier sur un petit écran.

## Ce que je laisse de côté

- **Le prix changé par l'annonceur entre l'étape 2 et l'envoi** : le total enregistré est celui du moment de l'envoi, comme aujourd'hui. Le client
  le lit sur la page de sa réservation et peut encore l'annuler.
- **Le total sur la page de l'annonce ou dans la recherche** : il faudrait y choisir des dates.
- **Un maximum de voyageurs par annonce** et **l'import des calendriers** : deux autres sujets.

## Ce que j'ai décidé seul

- Les voyageurs d'abord, puis l'arrivée et le départ, une ligne chacun avec leur heure (« ajouter date checkin et checkout dans la page de calcul »,
  « renommer votre total par récapitulatif et mettre voyageurs en premier ») ; la note de paiement et la règle d'annulation restent aux deux étapes.
- En modifiant, la caution est elle aussi celle gardée par la réservation : c'est elle que montre sa page. La réduction est celle de l'annonce
  aujourd'hui, comme dans le calcul déjà en place.
- Les absences de l'annonceur restent à la première étape, avant les dates.

## Ce qui a été fait

- Serveur : `StepSummary` et `Form::stepSummary()` (paquet des formulaires), `StaySummary`, `StayPricing::deposit()`, les étapes et le contrôle
  des dates dans `OfferBookingForm` ; textes en français, anglais et allemand.
- App : `FormStepSummary`, affiché par `DynamicForm` en tête de l'étape suivante.
- Tests : `BookingTotalStepTest`, `FormApiTest`, `FormSteps.test.tsx`, `FormService.test.ts`.
- Vu dans le simulateur : un séjour de 7 jours avec réduction et caution, le retour, la visite, l'envoi (même total sur la page de la
  réservation), puis « Modifier » après un changement de prix.

## Ce que je n'ai pas vérifié

- Les étapes en anglais et en allemand à l'écran, ni un petit téléphone : par les tests et la mise en page seulement.
- Les formulaires d'annonce, de pack et de partenaire à l'écran : par leurs tests.

## Ce qui reste en suspens

- Vérification indépendante : GO, sans écart bloquant. Avec un prix par jour qui n'est pas rond (15 005 FCFA, 10 %), les lignes arrondies peuvent
  ne pas tomber juste d'un franc ; le total est celui de la réservation, dont la page a déjà cet arrondi.
- Vu en passant, déjà là avant : le calendrier de la date de départ s'ouvre sur le mois en cours, même quand l'arrivée est le mois suivant.
