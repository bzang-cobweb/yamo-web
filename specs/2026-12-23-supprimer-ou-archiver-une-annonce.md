# 2026-12-23 — Supprimer ou archiver une annonce qui a des réservations

Validation : oui, par l'humain le 2026-12-23 (« valider le contrat et passer en mode nuit »).

Demande (chat du 2026-12-23) : « la suppression d'une annonce est délicate surtout lorsqu'elle a des réservations acceptées et
terminées », « pourquoi ne pas supprimer meme si une réservation est en attente ? », « mais pourquoi meme avoir besoin de l'annonce pour
donner son avis ? », « proposer moi un moyen de me passer de l'annonce et d'avoir toutes les infos […] genre mettre le titre dans un
champ titre de la réservation », « il faudrait juste mettre à null le champ offer_id dans la réservation », puis « oui, mettre le contrat
à jour mais suppression définitivement 12 mois après », « Les 12 mois sont fixés: en back office », « L'annonceur est informé du
délai: non ».

## Ce qui se passe aujourd'hui

- Dans l'app, une réservation en attente ou acceptée bloque la suppression, l'archivage et le passage en brouillon. Au back-office,
  l'équipe peut toujours supprimer.
- Une annonce supprimée reste en base sans limite de temps ; l'équipe peut la restaurer.
- La réservation garde ses dates, son prix, sa remise et son total. Titre, adresse, caution, charges et annonceur sont lus dans
  l'annonce : la renommer change aussi les anciens reçus.
- Annonce en brouillon, archivée, sans pack en cours ou supprimée : le client ne peut plus donner son avis. Supprimée : ses avis sortent
  de la note de l'annonceur.
- « Voir l'annonce », sur la page d'une réservation, reste affiché même quand l'annonce ne s'ouvre plus.

## Ce que je propose

### 1. Une seule chose bloque : une réservation acceptée, pas encore terminée

| L'annonce a une réservation… | Supprimer | Archiver ou passer en brouillon |
|---|---|---|
| en attente | oui, elle est refusée d'office | oui, elle est refusée d'office |
| acceptée, pas encore terminée | non | non |
| terminée, refusée, annulée ou expirée | oui | oui |

- **Supprimer** : la même règle au back-office, une par une ou par lot, super administrateur compris (exception à « le super
  administrateur peut tout faire »). L'équipe garde « Désactiver ».
- **Changer le statut** au back-office : l'équipe garde la main, comme aujourd'hui, et aucune réservation n'y est refusée d'office.

### 2. Les réservations en attente refusées d'office

- Dans la même opération que la suppression, l'archivage ou le passage en brouillon : tout passe, ou rien.
- Le client est prévenu comme pour tout refus : e-mail et SMS selon ses réglages, et dans son fil. Le mot, dans sa langue :
  « L'annonce n'est plus disponible. » La réservation reste dans son historique, « Refusée ».
- Une demande acceptée au même instant bloque l'opération.

### 3. Ce que voit l'annonceur

« Supprimer » est toujours en bas de la page de l'annonce. Son panneau :

| Situation | Le panneau |
|---|---|
| suppression possible | les conséquences, « Pour la retirer seulement un temps, archivez-la plutôt. », puis « Supprimer » |
| … avec des demandes en attente | en plus : « 2 réservations en attente seront refusées, et les clients prévenus. » |
| … avec une mise en avant en cours | en plus : « Sa mise en avant, payée jusqu'au 17 janv. 2027, sera perdue. » |
| une réservation acceptée | « Cette annonce a une réservation acceptée : elle ne peut être ni supprimée ni archivée avant la fin du séjour ou de la visite. », sans bouton d'action |

Le passage en brouillon dit aussi, dans sa confirmation, les demandes qui seront refusées ; le formulaire de l'annonce le dit sous le
champ « Statut ».

### 4. La réservation garde sa copie de l'annonce

| Copié | Suit l'annonce tant que la réservation est ouverte |
|---|---|
| titre, dans ses langues | oui |
| sous-titre (« Location · Appartement · Douala »), dans ses langues | oui |
| adresse, avec son lieu (région, ville) pour les filtres | oui |
| montants encore lus dans l'annonce : caution, et pour une visite prix, loyer, charges, avance | non, ceux de la demande |
| annonceur et pays | ils ne changent jamais |

- Ouverte : en attente, ou acceptée et pas terminée. Ensuite, plus rien ne bouge.
- Listes, page de la réservation, reçu, calendrier, messages, recherche, droits et avis lisent cette copie, pas l'annonce.
- Restent lus dans l'annonce : le téléphone, les instructions d'arrivée et la date de disponibilité, utiles jusqu'à la fin du séjour
  seulement ; la photo, remplacée par l'image par défaut si elle n'existe plus.
- La règle « adresse masquée » s'applique comme aujourd'hui.
- Les réservations existantes reçoivent les infos actuelles de leur annonce : les anciennes ne sont pas connues.
- `offer_id` devient facultatif, et passe à `null` si l'annonce est effacée ; la réservation n'est plus effacée avec elle.

### 5. L'avis ne dépend que du séjour

- Un séjour terminé donne droit à un avis, quel que soit l'état de l'annonce, même supprimée ou effacée. L'invitation part aussi, au
  client comme à l'annonceur.
- La note de l'annonceur compte tous les avis reçus.
- Restent les limites liées aux personnes : annonceur suspendu ou supprimé, deux membres en blocage. Le délai de modification et la
  publication des avis ne changent pas. Pas de délai pour donner un avis.
- Remplace la décision `2026-11-19-avis-offre-archivee`.

### 6. « Voir l'annonce »

Le lien n'est affiché que si le lecteur peut ouvrir l'annonce. Il revient si elle est republiée ou restaurée.

### 7. L'annonce supprimée est effacée définitivement, après 12 mois par défaut

- Chaque nuit, une tâche efface les annonces supprimées depuis plus longtemps que le délai. Jusque-là, l'équipe peut les restaurer ; une
  annonce restaurée puis supprimée de nouveau repart pour le délai entier.
- Le délai se règle au back-office, page « Application », onglet « Annonces » (créé s'il n'existe pas) : « Effacement définitif d'une
  annonce supprimée », en mois, de 1 à 60, vide = 12. L'aide du champ prévient : le délai vaut aussi pour les annonces déjà supprimées ;
  le raccourcir peut donc en effacer dès la nuit suivante, sans retour possible.
- **Effacés avec elle** : textes, photos (fichiers compris), adresse de l'annonce, téléphone, jours bloqués, favoris, statistiques, et
  les questions des visiteurs avec leur fil.
- **Gardés** : les réservations avec leur copie, leur fil, leur reçu et leurs avis ; les paiements et leurs packs ; les signalements et
  les mesures de l'équipe.
- **Attendent** : une annonce dont un signalement n'est pas traité, ou qui a encore une réservation ouverte. Elle est effacée la nuit
  qui suit la fin de ce motif.
- Une annonce qui échoue n'empêche pas les autres ; l'erreur est journalisée.
- Personne ne peut effacer à la main, super administrateur compris. Le back-office montre, sur une annonce supprimée, la date de son
  effacement.
- L'annonceur n'est pas informé du délai : ni dans le panneau, ni par message.
- La politique de confidentialité dit seulement, sans durée, qu'une annonce supprimée est gardée un temps limité, puis effacée.

## Ce qui ne change pas

- La suppression, la suspension et le vidage d'un compte. Les annonces d'un compte supprimé suivent ce délai si elles sont
  supprimées.
- Les packs : une annonce archivée garde sa place, que l'annonceur peut libérer.
- « Dupliquer » : la copie repart sans avis.

## Découpage

1. La copie : migration additive, reprise des réservations existantes, `offer_id` facultatif.
2. Lire la copie partout où le code lit l'annonce depuis la réservation.
3. La règle de blocage et le refus d'office.
4. Le panneau « Supprimer » et les confirmations.
5. Les avis et « Voir l'annonce ».
6. L'effacement définitif et son réglage.
7. Textes en français, anglais et allemand ; documentation ; phrase dans la politique de confidentialité ; décisions.

Tout est servi par le serveur : pas de nouvelle version de l'app prévue. Si l'app devait changer, je m'arrête et je le présente d'abord.
Chaque migration tourne avant le nouveau code ; aucune donnée n'est effacée par une migration.

## Critères de succès

- Chaque ligne du tableau de la règle est vérifiée dans l'app et au back-office, super administrateur compris, une par une et par lot.
- Supprimer, archiver ou passer en brouillon avec deux demandes en attente les refuse toutes les deux ; chaque client est prévenu une
  fois. Une demande acceptée entre-temps empêche l'opération, et aucune n'est refusée.
- Renommer une annonce change le titre d'une réservation ouverte, pas celui d'une réservation terminée ni de son reçu.
- Après l'effacement d'une annonce, le client et l'annonceur ouvrent la liste, la page, le fil, le reçu et l'avis de leur réservation
  sans erreur ; le back-office aussi.
- Un client donne son avis après un séjour dans une annonce archivée, en brouillon, supprimée ou effacée, et la note de l'annonceur le
  compte.
- L'effacement ne touche ni une annonce supprimée depuis moins longtemps que le délai réglé, ni une annonce non supprimée, ni celle dont un signalement est
  en attente ; il ne laisse aucun fichier photo.
- « Voir l'annonce » n'ouvre jamais une page introuvable.
- La suite complète passe, et un essai sur MariaDB, annulé ensuite, le confirme.
