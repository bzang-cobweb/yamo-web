# Contrat — Prévenir le membre quand un pack se termine

- **Demande** : « des idées sur ce qui n'est pas couvert sur les packs ? », puis « Préparer le contrat » (humain, chat du
  2026-12-22).
- **Validation** : validé par l'humain le 2026-12-22 (« Valider avec relance ») : la relance d'un premier achat impayé en fait
  partie.

## Ce que j'ai compris

Un pack payé se termine aujourd'hui sans un mot : l'annonce ou le partenaire disparaît de l'app, et son détenteur ne
l'apprend qu'en ouvrant l'app. Il reçoit un message à la demande, à la validation et au refus, jamais autour de la fin.

Le système envoie de lui-même deux messages :

| Message | Quand | Ce qu'il dit |
|---|---|---|
| **Bientôt terminé** | le matin, 3 jours avant la fin | la date de fin, ce qui se passera alors, et comment prolonger |
| **Terminé** | le matin du lendemain du dernier jour | ce qui n'est plus affiché ou mis en avant, et comment le reprendre |

Ces 3 jours se règlent au back-office, dans « Application » (« bientôt terminé x jours en faire une variable fixée à 3 », puis
« oui à régler dans l'app », humain, 2026-12-22) ; vide : 3. C'est un réglage à part du délai de « Prolonger » (7 jours par
défaut), déjà visible à ce moment-là.

### Ce que dit le message, selon le type

| Type | À la fin |
|---|---|
| Annonce | « ses 3 annonces ne seront plus affichées » |
| Annonce à la une, Annonce en vedette dans la région | « l'annonce reste affichée, sans être mise en avant » ; si elle n'a plus de pack qui l'affiche, le message ne le promet pas |
| Partenaire | « le partenaire ne sera plus affiché » |
| Partenaire en vedette | « le partenaire reste affiché, sans être mis en avant » ; même réserve |

### À qui, et comment

- À une seule personne par pack, comme les autres messages d'un abonnement : celle qui a pris le dernier abonnement si elle
  le gère encore, sinon la première qui le gère.
- Par e-mail et SMS, selon les canaux vérifiés et gardés dans son réglage « Rappels » (qui existe déjà : « Les rappels avant
  un séjour, un avis à laisser » ; son texte ajoutera la fin d'un pack), dans sa langue.
- Aussi dans la conversation du pack, dans l'app. Il ne compte pas comme un message à lire pour l'équipe.
- Le lien ouvre le pack, ou la page de l'annonce ou du partenaire pour une mise en avant.

### Une seule fois, et seulement s'il est utile

| Cas | Ce qui se passe |
|---|---|
| Pack prolongé | plus de « Terminé » ; les deux messages repartent pour la nouvelle fin |
| Prolongation demandée, paiement en attente | les deux partent avec un autre texte : le paiement n'est pas encore confirmé, son montant et sa référence, et « si vous avez déjà payé, ne tenez pas compte de ce message » |
| Compte suspendu, pack en pause | rien ; ils repartent après la réactivation, sur la nouvelle fin |
| Pack d'annonces vide | envoyé, sans parler d'annonces |
| Mise en avant sans annonce (archivée, désactivée) | rien |
| Aucune formule proposée dans le pays, ou « Prolonger » pas encore visible (délai réglé à moins de 3 jours) | envoyé, sans proposer de prolonger |
| Pack validé à moins de 3 jours de sa fin, ou matin manqué | « Bientôt terminé » part le matin suivant, tant que le pack court |
| Pack terminé avant la mise en service | rien : pas de message pour de vieux packs |

## Découpage prévu

1. Le réglage du délai dans « Application » (colonne additive), à côté de ceux de « Prolonger ». Deux colonnes sur les packs,
   la fin pour laquelle chaque message est parti (migration additive) : c'est ce qui garantit un seul envoi par fin, et un
   nouvel envoi après une prolongation.
2. Une commande lancée chaque matin à 10 h, comme les rappels des réservations.
3. Les deux messages et leurs textes, en français, anglais et allemand.
4. Leur ligne dans la conversation du pack.
5. Tests ; `docs/packs.md` complétée ; décision consignée.

## Critères de succès

- Un pack qui se termine dans 3 jours donne un message, un seul, même si la commande tourne deux fois ; dans 4 jours, rien.
- Changer ce réglage au back-office change ce délai, sans toucher à celui de « Prolonger ».
- Une prolongation impayée donne un message avec son montant et sa référence, pas une invitation à prolonger.
- Le lendemain de sa fin, il en donne un second, un seul.
- Prolongé, il ne donne pas « Terminé », et repart pour sa nouvelle fin.
- Un compte suspendu ne reçoit rien ; une mise en avant sans annonce non plus.
- Chaque type dit ce qui disparaît vraiment.
- Qui a coupé les SMS, ou les e-mails, dans « Rappels » n'en reçoit pas.
- Le compteur « Messages » de l'équipe ne bouge pas.
- L'app n'a pas besoin d'une nouvelle version.
- Les tests des modules Subscription, Offer, Partner et Conversation passent.

## Questions ouvertes (défaut appliqué sans réponse)

- **Relancer un premier achat impayé** (pack jamais démarré, donc sans fin, que les deux messages ne couvrent pas) : non
  (défaut). Sinon : une seule relance, 3 jours après la demande, avec le montant et la référence ; pas d'annulation
  automatique, le membre a pu payer sans que l'équipe ait encore validé.
  Après la relance, plus aucun message au membre, et rien d'automatique : la demande reste en attente dans « Abonnements
  membres », comptée au menu comme aujourd'hui, jusqu'à ce que l'équipe la valide ou la refuse avec un motif, ou que le
  membre la supprime. Pas de filtre des demandes anciennes (« pas de filtre », humain, 2026-12-22).
- **Les SMS, qui coûtent** : e-mail et SMS (défaut), comme les autres messages d'un abonnement. Sinon : e-mail seul, et SMS
  seulement sans e-mail vérifié.
- **Plusieurs packs qui finissent le même jour** : un message par pack (défaut). Sinon : un message groupé.
- **Un pack gratuit** : prévenu aussi (défaut), c'est le moment de proposer une formule payante.

## Hors de ce contrat

Corriger une validation, rendre une mise en avant après réactivation, le reçu, les revenus : chacun à
part.

## Amendement A (humain, 2026-12-22) : « ajouter un bouton rappel en backoffice si nécessaire »

Nécessaire pour les paiements en attente, relancés une seule fois par le matin. « Rappeler », sur la fiche d'un pack et sur
celle d'un abonnement en attente, pour qui peut traiter les abonnements : montre à qui, le texte et la date du dernier
rappel, puis envoie. Un par jour et par pack au plus, celui du matin compris (« un rappel par jour et par pack maximum »,
humain, 2026-12-22) ; il vaut celui du matin.

## Amendement B (humain, 2026-12-22) : « ajouter un autre rappel automatique le jour meme »

« Se termine aujourd'hui », le matin du dernier jour, une fois par fin, avec les règles de « Bientôt terminé ». Jamais les
deux le même matin : un délai réglé à 0 ne garde que celui du jour même.

## Amendement C (humain, 2026-12-22) : « supprimer le rappel terminé »

« Terminé » est retiré : il répétait les deux premiers. Rien ne part après la fin d'un pack, et ce que ce contrat en dit plus
haut ne vaut plus. « Rappeler » n'est proposé sur un pack fini que s'il attend un paiement. Un matin manqué le dernier jour
n'est pas rattrapé.

## Amendement D (humain, 2026-12-22) : « carte rappel Abonnement . rappel »

Dans « Messages », la carte commence par « Abonnement · Rappel » tant que le rappel est le dernier message ; dessous, le nom du
pack et sa ligne habituelle.

## Amendement E (humain, 2026-12-22) : « Préciser »

Une annonce peut être à la une et en vedette dans la région : le texte nomme la mise en avant qui se termine, et ce que
l'annonce ne sera plus (« mais ne sera plus à la une »), au lieu de « sans être mise en avant », faux si l'autre continue.

## Ce que j'ai décidé seul

- Un matin manqué se rattrape pendant 7 jours ; au-delà, la relance d'un achat ne part plus.
- L'abonnement d'un partenaire qui n'est plus publié ne prévient de rien, comme une mise en avant sans annonce.
- Un partenaire dont un administrateur est suspendu : le message va à un autre administrateur.
- Une prolongation demandée après la fin et restée impayée n'est pas relancée le matin ; « Rappeler » le permet.

## Ce qui a été fait

Le réglage, les trois messages, la commande `pack:remind` à 10 h, la ligne dans la conversation, « Rappeler », les textes en
trois langues, `docs/packs.md`, les tests (`PackRemindersTest`).

## Ce que je n'ai pas vérifié

Un e-mail ou un SMS réellement reçu, et le rendu du back-office dans un navigateur.
