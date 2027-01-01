# Les rappels des réservations

« Le matin » veut dire **10 h dans le pays de la réservation** ([le jour du pays](le-jour-du-pays.md)).

> Quels messages le système envoie-t-il de lui-même autour d'une réservation, à qui et quand ?

En plus des messages envoyés quand quelqu'un agit (une demande, une réponse, une annulation), le système envoie de
lui-même des rappels et des avertissements, au client qui a fait la demande et à l'annonceur qui la reçoit.

## Comment ils arrivent

Chaque rappel part par **e-mail** et par **SMS**, mais seulement sur les canaux que la personne a confirmés (une adresse
ou un numéro vérifié) et qu'elle a gardés dans ses réglages de notifications. Chaque rappel part **une seule fois** pour
une réservation donnée. Son lien ouvre l'app au bon endroit.

## Sans réponse de l'annonceur

| Rappel | Quand | À qui | Ce qu'il dit | Où il mène |
|---|---|---|---|---|
| **Réservation sans réponse** | 72 heures après la demande (réglé dans « Application », onglet « Réservations »), si sa date n'est pas passée | l'annonceur | que la réservation attend toujours sa réponse | la page de la réservation, pour accepter ou refuser |
| **Demande expirée** | dès qu'une demande expire : sa date est passée sans réponse | le client | que l'annonceur n'a pas répondu à temps, et qu'il peut faire une autre demande | la page de la réservation |
| | | l'annonceur | qu'il n'a pas répondu à temps et que la demande a expiré | la page de la réservation |

## La veille

| Rappel | Quand | À qui | Ce qu'il dit | Où il mène |
|---|---|---|---|---|
| **C'est demain** | le matin de la veille d'un séjour ou d'une visite acceptés | le client | que son séjour commence demain, ou que sa visite a lieu demain ; l'e-mail contient les instructions d'arrivée du logement, le SMS renvoie à l'app pour les lire | ses réservations |
| | | l'annonceur | que le client arrive demain, ou vient visiter demain | le calendrier de l'offre, ouvert sur ce jour |

Ce rappel apparaît aussi dans la discussion de la réservation, chez les deux.

## Après un séjour

Une visite ne donne pas lieu à un avis : ces invitations ne concernent que les séjours.

| Rappel | Quand | À qui | Ce qu'il dit | Où il mène |
|---|---|---|---|---|
| **Votre avis** | le matin du lendemain de la fin d'un séjour, tant que le client n'a pas donné son avis, quoi que soit devenue l'annonce | le client | que son séjour est terminé et qu'il peut laisser un avis sur le logement | la page de la réservation |
| **Noter le client** | au même moment, tant que l'annonceur n'a pas noté le client | l'annonceur | que le séjour est terminé et qu'il peut noter le client | la page de la réservation |
| **Derniers jours pour votre avis** | le matin, 3 jours avant la [date limite des avis](avis.md#la-date-limite) | celui des deux qui n'a pas encore donné son avis | qu'il ne reste que quelques jours, avec la date limite | la page de la réservation |
| **Invitation de l'annonceur** | quand l'annonceur la déclenche, depuis la page d'un séjour terminé dont le client n'a pas encore donné son avis, avant la date limite | le client | l'invitation à laisser un avis, avec le mot de l'annonceur s'il en a écrit un | la page de la réservation |
| **Vous avez été noté** | quand l'annonceur note le client pour la première fois | le client | tant que le client n'a pas donné son avis, que l'annonceur l'a noté et qu'il lira la note une fois le sien donné ; ensuite, la note | la page de la réservation |
| **Nouvel avis sur votre annonce** | quand le client donne son avis pour la première fois | l'annonceur | tant qu'il n'a pas noté le client, que l'avis est donné et qu'il le lira une fois le sien donné ; ensuite, la note | la page de la réservation |
| **L'annonceur a répondu à votre avis** | quand l'annonceur publie sa [réponse](avis.md#répondre-à-un-avis) pour la première fois, par e-mail seulement | le client | que la réponse est publique, sous son avis | la page de la réservation |

Les invitations automatiques ne partent pas pour un séjour terminé depuis plus d'une semaine : il n'y a pas de
rattrapage. Le rappel des derniers jours ne part pas si le délai réglé est de 4 jours ou moins : il suivrait de trop près l'invitation.
Aucune invitation et aucun rappel ne part tant que l'annonceur est suspendu ou supprimé, ou que l'un des deux a bloqué l'autre.
« Vous avez été noté » part même après un blocage : le client apprend alors à partir de quelle date il lira l'avis, au lieu d'être
invité à donner le sien.

## Ce qui change sans message

- **La fin d'un séjour** : la nuit qui suit le dernier jour, une réservation acceptée devient « Terminée ». Personne
  n'est prévenu à ce moment ; les invitations à donner son avis partent le lendemain matin.
