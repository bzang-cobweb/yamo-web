# Contrat — Les fils se comportent comme une messagerie instantanée

- **Demande** : « les textes envoyés utilisent seulement le channel notification push », puis « tous les messages dans les fils doivent agir
  comme une messagerie instantanée. donc quand un message y est ajouté à la conversation, la notification push au moins est envoyé
  aux membres » (humain, chat du 2026-12-23).
- **Validation** : non validé, mis de côté par l'humain le 2026-12-23 (« laisser de côté aujourd'hui la notification push »). Rien n'est commencé.

## Ce que j'ai compris

Dès qu'une ligne s'ajoute à un fil, message ou étape, **chaque autre membre du fil** la reçoit sur son téléphone par une notification
push, et le fil se met à jour tout seul s'il est ouvert.

### Où en est le projet

- **Aucun push ne part aujourd'hui.** « Notifications push » existe dans les réglages, mais le choix est seulement gardé.
- L'app ne sait ni demander la permission, ni recevoir un push. Un fil ouvert ne se met pas à jour tant qu'on n'y revient pas.
- Dans plusieurs fils, une seule personne est avertie. Les fils d'abonnement viennent d'être corrigés
  (décision 2026-12-23-tout-lecteur-du-fil-averti).

### Ce qui change pour un membre

| Situation | Ce qui se passe |
|---|---|
| Une ligne s'ajoute à l'un de ses fils | un push : qui écrit, le début du message ; l'étape pour un événement (« Paiement reçu ») |
| Il touche le push | l'app s'ouvre sur ce fil |
| Il a déjà ce fil ouvert | le message apparaît, sans bannière |
| Il est ailleurs dans l'app | une bannière, et la pastille « Messages » se met à jour |
| Plusieurs messages d'un même fil | regroupés par le téléphone |
| Il est l'auteur | rien |
| Il a plusieurs téléphones | chacun reçoit le push |
| Il se déconnecte, ou son compte est suspendu ou supprimé | plus aucun push sur ses appareils |
| Il a refusé la permission, ou coupé « Notifications push » | pas de push ; un fil ouvert se met quand même à jour, en quelques secondes |

### Les fils concernés

| Fil | Averti aujourd'hui | Averti ensuite |
|---|---|---|
| Réservation, question sur une annonce | l'autre membre | pareil |
| Abonnement, mise en vedette | tous les lecteurs | pareil, « Prolongation annulée » comprise |
| Validation d'un partenaire | un seul membre, ou les administrateurs, selon le cas | tous ses membres |
| Signalement, mesure de l'équipe | le membre concerné | pareil |

L'équipe travaille au back-office, sans l'app : elle garde ses alertes par e-mail et SMS.

## La question à trancher : que deviennent l'e-mail et le SMS ?

Tes deux messages se lisent de deux façons (« seulement le push », « le push au moins »).

- **A. Recommandé : le push d'abord, l'e-mail en secours.** Un membre qui peut recevoir le push n'a ni e-mail ni SMS pour une ligne de
  fil. Sans appareil enregistré ou sans push, il reçoit l'e-mail, ou le SMS s'il n'a pas d'e-mail vérifié. Personne n'est oublié, et presque
  plus de SMS à payer.
- **B. Le push seul.** Un membre sans push ne voit le message qu'en ouvrant l'app.
- **C. Le push en plus** de l'e-mail et du SMS d'aujourd'hui. Chaque message arrive jusqu'à trois fois.

**Ne changent pas, quel que soit le choix** : les codes de connexion, l'e-mail de suspension, l'invitation à rejoindre un partenaire, qui
ne passent pas par un fil lu dans l'app.

**Défaut sans autre réponse** : A.

## Ce qu'il me faudra de toi

1. Un compte **Apple Developer** payant, pour les iPhone.
2. Un projet **Firebase** (Google), pour Android.
3. Un compte **Expo**, dont le service transmet les push aux deux. Il est gratuit.

Tu poses toi-même les clés ; je te donnerai les étapes. Le développement et les tests du serveur peuvent commencer sans elles. L'essai sur
un téléphone, non. **Expo Go ne suffira plus** : il faudra une version de développement de l'app.

## Découpage prévu

1. **Serveur, les appareils** : une table des appareils d'un compte (migration additive), enregistrés à la connexion, retirés à la
   déconnexion, à la suspension et à la suppression ; un appareil que le service déclare disparu est retiré.
2. **Serveur, l'envoi** : le canal push, en file d'attente, avec les relances existantes, et l'e-mail en secours (choix A).
3. **Serveur, une seule règle** : l'alerte part de l'ajout d'une ligne au fil, pour tous ses membres. Les envois propres à chaque écran
   sont retirés, pour qu'aucun message n'arrive deux fois.
4. **App** : permission demandée à l'ouverture du premier fil, réception, ouverture du bon fil, fil et pastille à jour sans rien toucher.
   Les textes restent servis par le serveur.
5. Réglages, documentation, politique de confidentialité (nommer Expo, Apple et Google comme intermédiaires), décision.

## Critères de succès

- Une ligne ajoutée à n'importe quel fil produit exactement un push par appareil de chaque autre membre, et aucun pour l'auteur.
- Un fil ouvert affiche la nouvelle ligne sans action, avec ou sans permission.
- Un compte déconnecté, suspendu ou supprimé ne reçoit rien.
- Avec le choix A, un membre sans push reçoit un e-mail ou un SMS, jamais en plus d'un push.
- Une panne du service push ne bloque ni ne perd aucun message.
- Vérifié sur un vrai iPhone et un vrai Android.

## Hors de ce contrat

« En train d'écrire », les réponses depuis la notification, les photos dans un fil, les push sans rapport avec un fil (offres, nouveautés).
