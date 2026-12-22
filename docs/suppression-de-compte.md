# Supprimer un compte

Que se passe-t-il quand un membre supprime son compte, ou quand l'équipe le supprime, et que reste-t-il ensuite ?

## En bref

1. **Le jour même**, le compte est désactivé et ses réservations qui n'ont pas commencé sont annulées.
2. **Pendant 30 jours**, il peut revenir.
3. **Ensuite**, il est **vidé** de ses données personnelles. Il n'est jamais effacé : son nom d'utilisateur, et ce qui concerne
   aussi les autres membres ou la comptabilité, restent.

## Le jour de la suppression

Le même processus sert au membre et à l'équipe.

| | Par le membre | Par l'équipe |
|---|---|---|
| Comment | dans l'app : une raison, puis un code | au back-office : « Supprimer », ou depuis un signalement |
| Appareils | déconnectés | déconnectés |
| Réservations pas commencées, acceptées ou sans réponse | annulées pour de bon, l'autre membre prévenu | pareil |
| Séjour commencé | continue, l'autre membre est prévenu | pareil |
| Annonces | cachées ; elles reviennent s'il récupère son compte | désactivées ; l'équipe les réactive une par une |
| E-mail et numéro | réservés jusqu'au vidage, puis libres | bloqués pour de bon |
| Qui peut le faire revenir | lui-même, en se reconnectant, ou l'équipe | l'équipe seule (« Restaurer ») |

L'écran de suppression dit au membre combien de réservations seront annulées. Aucune réservation ne l'empêche de partir.

## Ce que voit l'autre membre

Le nom d'utilisateur reste partout (fils, avis, réservations), sans photo ni lien.

| Sa réservation | Il voit |
|---|---|
| à venir | « Annulée », et un message qui lui dit pourquoi |
| séjour en cours | tout comme avant, téléphone et adresse compris ; un message lui dit que l'autre n'est plus joignable dans l'app |
| terminée | tout comme avant, sans le téléphone |

## Quand le compte est vidé

Chaque nuit, pour les comptes supprimés depuis 30 jours. **Un séjour en cours fait attendre** : le compte est vidé la nuit qui suit
la fin du dernier séjour.

| Effacé pour de bon | Gardé |
|---|---|
| nom, prénom, genre, date de naissance, description | nom d'utilisateur, que personne d'autre ne peut prendre |
| e-mail, numéros, mot de passe, contact d'urgence | réservations, messages, avis (les notes ne changent pas) |
| photo de profil, pièces d'identité | signalements et mesures de l'équipe |
| favoris, listes, membres bloqués, réglages | packs et achats |
| photos, description, instructions d'arrivée, téléphone et e-mail de ses annonces | titre, catégorie, prix et adresse de ses annonces |
| destinataire (nom, prénom, genre) et indications de ses adresses enregistrées | ses adresses elles-mêmes (rue, ville), toujours liées au compte |

- Ses demandes d'abonnement en attente sont refusées.
- Il sort de ses partenaires et de leurs fils ; s'il en était le seul administrateur, le plus ancien membre restant le devient.
- Un compte encore suspendu à ce moment garde son e-mail et son numéro bloqués.
- Ce n'est pas un anonymat complet : le nom d'utilisateur est souvent formé du prénom et du nom.

## Au back-office

- **Utilisateurs**, filtre « Comptes supprimés » : « Restaurer », ou « **Vider le compte** » sans attendre les 30 jours. Pendant un
  séjour en cours, le vidage est impossible et la fenêtre dit jusqu'à quand.
- Un compte vidé n'est plus dans la liste et ne se restaure pas. Ses packs, achats, réservations et signalements se consultent
  toujours, à son nom d'utilisateur.

## Sur le serveur

La tâche `auth:purge-deleted-accounts` vide les comptes à minuit ; elle peut être relancée sans risque. Elle ne tourne que si le
planificateur de Laravel tourne. En local, ddev s'en charge. **En production, il faut cette ligne dans le cron** :

```
* * * * * cd /chemin/du/projet && php artisan schedule:run >> /dev/null 2>&1
```

Sans elle, aucun compte n'est vidé, et les rappels ne partent pas non plus. Le délai se règle avec
`AUTH_ACCOUNT_DELETION_GRACE_DAYS` (30 par défaut).

Voir aussi : [Bloquer un membre, suspendre un compte](blocage-et-suspension.md), [Les packs et les mises en avant](packs.md).
