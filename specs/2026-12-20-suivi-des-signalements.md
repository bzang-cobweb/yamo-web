# Contrat — Suivi d'un signalement pour qui signale

- **Demande** : « faire la notification au membre qui a signalé donc ajouter un lien mes signalements dans espace
  client ? on ne signale un membre qu'une seule fois, si c'est déjà fait on ouvre le fil messages du signalement »,
  « est-ce qu'un signalement bloque toutes actions (réserver, profil, ...) entre les 2 membres ? », puis « Oui,
  propose-moi le contrat avec la coche bloquer dans le signalement », puis « enlever la coche bloquer dans
  signalement » (humain, chat du 2026-12-20).
- **Validation** : validé par l'humain le 2026-12-20 (« Valider le contrat »).

## Ce que j'ai compris

Un signalement ne bloque rien entre les deux membres : il va à l'équipe, qui sanctionne (jusqu'à la suspension). Le
formulaire de signalement ne propose pas de bloquer ; le blocage d'un membre n'est pas dans ce contrat.

### Le suivi pour qui signale

1. **Le fil du signalement** : à l'envoi, une conversation « Signalement · <membre> » s'ouvre dans « Messages », entre
   l'auteur du signalement et l'équipe Stay. Son premier message est le motif et le texte du signalement. Le membre
   signalé n'y est pas et n'en sait rien.
2. **Compléter** : l'auteur peut y écrire (faits nouveaux, captures en texte) ; l'équipe y répond depuis le back-office,
   sur la page du signalement (comme « Messages » des abonnements). Chaque message prévient l'autre partie, comme les
   autres fils.
3. **La notification de traitement** : quand l'équipe marque le signalement traité, une étape s'ajoute au fil :
   « L'équipe a examiné votre signalement et pris les mesures nécessaires. », avec la notification habituelle d'une
   étape. La mesure prise (avertissement, suspension…) n'est jamais dite.
4. **Une seule fois par membre** : si l'auteur a déjà signalé ce membre, « Signaler » devient « Voir mon signalement »
   et ouvre le fil, sur la page du membre et dans son panneau. Le serveur refuse un second signalement.
5. **« Mes signalements »** dans l'espace client (sous « Confidentialité ») : ses signalements, les plus récents
   d'abord — le membre, le motif, la date, « En cours » ou « Traité » ; chaque ligne ouvre le fil. Absent tant qu'il
   n'en a fait aucun.

## Découpage prévu

1. Le signalement, sujet de conversation (`Conversable`, sorte `report`) : participants l'auteur et le compte de
   l'équipe ; premier message ; étape « traité » ; réponse de l'équipe depuis la page du signalement.
2. Un seul signalement par paire (règle et refus du serveur) ; « Voir mon signalement » servi à la place de
   « Signaler ».
3. « Mes signalements » dans le menu de l'espace client (liste servie).
4. Textes fr, en, de ; tests ; vérification sur MariaDB et dans l'app (captures).

## Critères de succès

- Après un signalement, son auteur le retrouve dans « Messages » et dans « Mes signalements » ; il y écrit et lit les
  réponses de l'équipe ; le membre signalé ne voit rien.
- Quand l'équipe le traite, l'auteur est prévenu, sans connaître la mesure prise.
- Un membre ne peut signaler le même membre qu'une fois ; ensuite le lien ouvre son fil.
- Un signalement ne change rien entre les deux membres : profils, annonces, réservations et messages restent comme avant.
- Le super administrateur peut tout faire au back-office.
- L'app n'a pas besoin d'une nouvelle version (le lien du signalement, la liste et le refus sont servis).
- Les tests des modules Auth, Offer et Conversation passent.

## Questions ouvertes (défaut appliqué sans réponse)

- **Les signalements déjà faits** (avant ce chantier) : leur fil est créé à partir de leur message, sans notification
  (défaut).
- **Un message de l'auteur sur un signalement traité** : le signalement repasse « à traiter » au back-office (défaut),
  la mesure déjà prise reste affichée.
- **Le compte de l'équipe** dans le fil : celui qui reçoit les demandes de partenaires, à défaut le premier super
  administrateur (défaut), comme pour les abonnements.

## Ce que j'ai décidé seul

- **La réponse de l'équipe** est une ligne sans auteur, signée « Stay » comme les autres étapes de l'équipe, pour ne
  jamais donner le nom d'un membre de l'équipe (un message ordinaire aurait mis son nom dans l'e-mail).
- **Les alertes à l'auteur** (réponse, traitement) partent par e-mail ou SMS selon ses préférences
  (`MemberReportUpdated`) : celles des messages pour une réponse, celles de l'activité du compte pour le traitement.
  L'équipe n'est pas alertée de l'ouverture d'un signalement (elle le voit au back-office) ; elle l'est d'un message
  de l'auteur, comme dans tout fil.
- **Le second signalement** est refusé avec « Vous avez déjà signalé ce membre. », sans index unique en base : des
  doublons existaient peut-être déjà. Le formulaire, rouvert depuis une page restée à « Signaler », le dit aussi (ni champ
  ni bouton, où suivre le signalement) : l'app ne sait pas remplacer un formulaire servi par un fil.
- **Le statut** (« En cours », « Traité ») en pastille en tête du fil et au bout de sa carte dans « Messages », comme
  pour les autres fils (« mettre le statut dans le fil messages comme pour les autres »).
- **La carte dans « Messages »** : « Signalement · <statut> », le membre, « <motif> · <date du signalement> » (« plutot :
  signalement . statut / membre / motif . date »).
- **« Concerne » de « Messages »** propose « Signalements » (après Annonces et Partenaires) ; choisi, son statut
  (« En cours », « Traité ») s'affiche directement : un « Concerne » d'un seul sujet n'a pas de puces de sujet
  (`ConversationListing`, règle générale).
- **La page du fil** a pour titre « Signalement · <motif> » et pour sous-titre le membre signalé (« fil messages : titre :
  signalement . motif, sous-titre : nom membre signalé ») ; pas de menu « Info » (il n'aurait rien à montrer).
- **Après l'envoi du signalement**, la page et le panneau du membre se rechargent dans l'app (`onDone` du panneau) :
  « Voir mon signalement » sans relancer (correction demandée : « il faut recharger la page de profil »).
- **« Mes signalements »** se place dans « Confidentialité », après « Recevoir une copie de mes données » ; sa ligne
  grise dit « 1 en cours · 2 traités ».
- **Au back-office**, l'action « Messages (n) » en haut du signalement montre le fil et envoie la réponse, en orange
  quand le dernier message de l'auteur attend une réponse ; « Marquer traité » ajoute l'étape au fil.
- **La relation des conversations entre les deux membres** s'appelle désormais `sharedConversations()` : le nom
  `conversations()` revient au fil du signalement, comme pour tout sujet de conversation.
- **Les signalements d'avant** : la commande `auth:open-report-threads` ouvre leur fil (lancée en local) ; à défaut,
  il s'ouvre à la première consultation.

## Ce qui a été fait

`MemberReport` sujet de conversation (sorte `report`, type court `member_report`) ; `MemberReportThreadService`
(ouvrir, écrire, répondre, traité) ; `MemberReportUpdated` ; formulaire `member.report.message` et
`POST /api/v1/member-reports/{report}/messages` ; un seul signalement par membre ; « Voir mon signalement » sur la page
et le panneau du membre ; « Mes signalements » (`auth.reports`) dans « Confidentialité » ; « Messages » et l'étape
« traité » au back-office ; l'en-tête du fil (`AddMemberReportToConversation`) ; textes fr, en, de ; commande
`auth:open-report-threads`. Tests : `MemberReportThreadTest` (fil, une seule fois, réponse et traitement sans la
mesure, retour à traiter, « Mes signalements »), `MemberApiTest` (« Voir mon signalement »). Suites Auth, Conversation
et Offer : 797 tests verts. Vérifié dans l'app sur le signalement local : page du membre, fil, réponse et traitement,
« Mes signalements », carte dans « Messages » (captures dans `captures-suivi-signalement/`).

## Ce que je n'ai pas vérifié

- L'action « Messages » du back-office à l'écran (certificat local refusé par le navigateur intégré) ; testée par
  Livewire.
- Le formulaire « Écrire » ouvert depuis l'app (testé par l'API).
- La réception réelle des e-mails et SMS.

## Ce qui reste en suspens

- Lancer `php artisan auth:open-report-threads` une fois en production.
