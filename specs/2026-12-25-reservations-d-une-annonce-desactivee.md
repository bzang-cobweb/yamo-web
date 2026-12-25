# 2026-12-25 — Les réservations d'une annonce que l'équipe désactive

Validation : oui, par l'humain le 2026-12-25 (« avec le bouton »).

Demande (chat du 2026-12-25) : « que se passe t'il si une annonce a des réservations acceptées, pas encore terminées l'équipe peut la
désactiver ? », puis « Préparer le contrat », sur la proposition de montrer les réservations dans la fenêtre « Désactiver » et de laisser
l'équipe choisir : les garder, ou annuler celles qui n'ont pas commencé.

Modifie un point de `2026-12-22-suspension-et-reservations.md` : « Annonce désactivée seule : ses réservations continuent » devient le
choix par défaut, et non plus le seul.

## Ce qui se passe aujourd'hui

- Désactiver une annonce ne touche à aucune réservation : les acceptées continuent, l'annonceur peut encore répondre à celles en attente.
- L'équipe n'en sait rien : ni « Désactiver » sur la fiche, ni « Traiter » un signalement ne parlent des réservations.
- Le client n'est pas prévenu. Pour une annonce frauduleuse, il peut se présenter à un logement qui n'existe pas.
- Pour annuler ces réservations, l'équipe doit suspendre ou supprimer le compte : toutes les réservations pas commencées du membre sont
  alors annulées, celles de ses autres annonces et celles qu'il a faites comme client comprises.

## Ce que je propose

### 1. L'équipe voit les réservations et choisit

Aux deux endroits où l'équipe désactive une annonce :

- la fiche de l'annonce, « Désactiver » ;
- un signalement, « Traiter » avec la mesure « Annonce désactivée ».

| L'annonce a… | La fenêtre montre |
|---|---|
| aucune réservation ouverte | rien de plus qu'aujourd'hui |
| des réservations pas commencées | leur nombre, « 2 acceptées pas commencées, 1 en attente. », et le choix ci-dessous |
| un séjour commencé | en plus : « 1 réservation commencée ou prévue aujourd'hui est gardée. » ; sans autre réservation, cette phrase seule, sans choix |

Le choix, « Ses réservations » :

- **Les garder** (coché au départ) : comme aujourd'hui, pour un défaut à corriger.
- **Annuler celles qui n'ont pas commencé** : pour une fraude ou un logement dangereux.

Le choix ne dépend pas de la règle citée : l'équipe décide.

### 1 bis. Changer d'avis plus tard

Sur la fiche d'une annonce déjà désactivée, le bouton « Annuler ses réservations » fait la même annulation : une fraude se confirme souvent
après coup.

- Il n'est là que s'il reste des réservations pas commencées, et que l'annonce n'est pas supprimée.
- Sa confirmation dit leur nombre, ce qui est gardé, et que c'est sans retour.
- L'annonceur l'apprend dans le fil de la désactivation, avec une alerte selon ses réglages.

### 2. Ce que devient chaque réservation

| Réservation de cette annonce | Les garder | Annuler |
|---|---|---|
| en attente | gardée, l'annonceur peut répondre | annulée |
| acceptée, pas commencée | gardée | annulée |
| acceptée, commencée (le jour même compte) | gardée | gardée |
| terminée, refusée, expirée ou déjà annulée | inchangée | inchangée |

- Seules les réservations de cette annonce sont touchées, pas celles des autres annonces du membre.
- La désactivation et les annulations se font ensemble : tout passe, ou rien.
- Les réservations sont relues à la confirmation : une demande arrivée ou acceptée pendant que la fenêtre était ouverte suit le choix.
- Une réservation annulée ne revient pas si l'annonce est réactivée. Ses dates sont de nouveau libres.

### 3. Ce que reçoit le client

Seulement si sa réservation est annulée : une étape signée Stay dans le fil, « Annulée par l'équipe », et un e-mail ou un SMS selon ses
réglages, dans sa langue.

- **En attente** : « Votre réservation de séjour « Studio meublé à Akwa » a été annulée par l'équipe Stay : l'annonce n'est plus
  disponible. Nous sommes désolés pour ce contretemps. »
- **Acceptée**, en plus : « Ne versez rien. Les paiements se font entre membres : Stay ne peut pas les rembourser. »

Le message ne parle ni de la règle enfreinte ni d'un signalement. La page de la réservation propose « Voir d'autres annonces » dans la même
région, comme après une suspension.

### 4. Ce que reçoit l'annonceur

Un seul message, celui de l'annonce désactivée, avec une phrase de plus selon le cas :

- **Gardées** : « Ses réservations en cours sont maintenues. »
- **Annulées** : « Ses 3 réservations pas commencées sont annulées, et les clients prévenus. », puis, avec un séjour commencé : « Une
  réservation commencée ou prévue aujourd'hui est maintenue. »

Sans réservation ouverte, rien de plus. Il voit aussi « Annulée par l'équipe » dans le fil de chaque réservation annulée, sans autre alerte.

### 5. Les conditions d'utilisation

À la phrase « Si Stay désactive ou supprime une de vos annonces, vous en êtes prévenu… » s'ajoute : « Si Stay désactive une annonce, ses
réservations qui n'ont pas commencé peuvent être annulées ; le client est alors prévenu. » En français, anglais et allemand ; la version
reste 1.0.

## Ce qui ne change pas

- « Compte suspendu », même pour une annonce signalée, et « Compte supprimé » : leurs réservations suivent déjà leur propre règle, sans choix.
- « Supprimer » reste impossible avec une réservation acceptée. Une fois les réservations annulées, et s'il n'y a pas de séjour commencé,
  l'annonce peut être supprimée.
- Changer le statut à la main : aucune réservation n'est touchée.
- Packs et mises en avant : l'annonce désactivée garde sa place.
- Les annonces déjà désactivées : rien n'est annulé après coup.

## Découpage

1. Compter et annuler les réservations d'une seule annonce, dans la même opération que la désactivation.
2. Le choix dans « Désactiver » et dans « Traiter » ; le bouton « Annuler ses réservations ».
3. Les messages au client et à l'annonceur ; conditions ; textes fr, en, de.
4. Tests ; `docs/annonce-supprimer-archiver.md`, `docs/blocage-et-suspension.md`, `docs/reservations-compte-suspendu.md` ; décision.

Aucune migration, aucune nouvelle version de l'app. Si un point l'exige, il est présenté avant d'être construit.

## Critères de succès

- Depuis la fiche comme depuis un signalement, « Annuler » ne laisse à l'annonce aucune réservation en attente ou acceptée pas commencée, et
  ne touche ni un séjour commencé, ni une réservation d'une autre annonce.
- « Les garder » ne change aucune réservation et n'écrit à aucun client.
- Chaque client concerné est prévenu une fois, sans la règle enfreinte ; l'annonceur reçoit un seul message, avec la bonne phrase.
- La fenêtre annonce les bons nombres, et rien quand il n'y a pas de réservation ouverte.
- Si une annulation échoue, l'annonce n'est pas désactivée et personne n'est prévenu.
- Les tests des modules touchés passent, un essai sur MariaDB, annulé ensuite, le confirme, et les deux fenêtres sont vues à l'écran.

- Le bouton « Annuler ses réservations » annule les mêmes réservations que la fenêtre, et disparaît ensuite.

## Choix confirmé

- **« Les garder » est coché au départ** : annuler touche des clients et ne se défait pas.

## Ajouté pendant le travail (demandes de l'humain, 2026-12-25)

« quand le client annule une réservation ou l'équipe tout se fait au même endroit dans le code ? », puis « c'est le même évènement quand
le client ou l'equipe annule » : toute annulation passe par le même code et lance le même évènement, `BookingCancelled`, avec sa raison
(décision `2026-12-25-un-seul-evenement-d-annulation`). Seul ce qui est dit, et à qui, change d'un cas à l'autre. Une réservation refusée
ou annulée au même instant n'est plus annulée deux fois.

## Ce que j'ai décidé seul

- **« Commencée ou prévue aujourd'hui »** au lieu de « séjour déjà commencé » : une visite du jour est gardée aussi.
- **Le nombre de réservations** est au-dessus du choix ; le bouton qui ferme la confirmation s'appelle « Retour », « Annuler » prêtant à
  confusion.
- **« Compte suspendu » pour une annonce signalée** : le fil de l'annonce ne parle pas des réservations, celui de la suspension le fait.

## Ce qui a été fait

- Le choix aux deux endroits, le bouton « Annuler ses réservations », les messages, les conditions, en trois langues.
- Une seule annulation et un seul évènement ; un test échoue si une annulation est réécrite ailleurs.
- 1 488 tests passent ; essai sur MariaDB, annulé ; les deux fenêtres et le bouton vus à l'écran, sans confirmer.
- Corrigé après la vérification (« Corriger », l'humain, 2026-12-25) : dans le fil d'une réservation annulée par Stay, le membre à cause de
  qui elle l'est lit son propre texte, dans sa langue, au lieu de celui écrit pour l'autre. Vaut aussi pour une suspension, un compte
  fermé ou supprimé ; les annulations déjà faites gardent leur ancien texte. De même pour un séjour
  commencé : « plus joignable », puis « de nouveau joignable » (demande du même jour).
- Vérification indépendante : aucun défaut de code bloquant ; son « non » ne portait que sur l'écran, qu'elle ne voyait pas
  (`.ia/runs/2026-12-25-reservations-annonce-desactivee/`).

## Ce que je n'ai pas vérifié

- L'envoi réel d'un e-mail ou d'un SMS ; deux personnes qui agissent au même instant.
- Le bouton « Retour » revu à l'écran après son changement de nom.

## Ce qui reste en suspens

- Rien. (« Ne versez rien », coupé dans le SMS, est depuis en tête du message : « Corriger », l'humain, 2026-12-25.)
