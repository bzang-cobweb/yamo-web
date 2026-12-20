# Contrat — Lire au back-office les conversations entre un membre signalé et l'auteur du signalement

- **Demande** : « comment j'accède dans le backoffice aux conversations entre le membre signalé et le membre qui signale
  si elles existent ? », « est-ce qu'on peut voir leur conversation dans le backoffice ? que font les autres app ? »,
  puis « Oui, propose-moi le contrat » (humain, chat du 2026-12-20).
- **Validation** : validé par l'humain le 2026-12-20 (« Valider le contrat »).

## Ce que j'ai compris

Aujourd'hui le back-office ne montre aucune conversation. Pour juger un signalement, l'équipe doit pouvoir lire ce que
les deux membres se sont écrit dans l'app, et seulement cela, comme le font Airbnb, Booking.com, Leboncoin ou Vinted
(lecture motivée par un signalement ou un litige, membres prévenus, accès restreint).

1. **Sur la page d'un signalement**, un bloc « Conversations entre eux » :
   - les conversations où **les deux membres** sont participants (réservation, annonce, partenaire…), les plus récentes
     d'abord, avec leur sujet et la date du dernier message ;
   - aucune : « Aucune conversation entre eux. ».
2. **Lire une conversation** : une page en lecture seule, ouverte depuis ce bloc. On y voit les messages dans l'ordre,
   chacun avec son auteur, sa date et son texte, et les événements du fil (demande acceptée, paiement…). On ne peut ni
   écrire, ni modifier, ni supprimer. Les messages ne sont pas marqués lus pour les membres.
3. **Qui peut lire** : une nouvelle permission, « Lire les conversations signalées » (`conversations.view_reported`),
   donnée à part des permissions des comptes. Le super administrateur l'a d'office (règle `HasBeforeAbility`).
4. **Chaque lecture est enregistrée** : qui, quand, quelle conversation, depuis quel signalement. Le détail du
   signalement affiche ces lectures (« Lue par … le … »).
5. **Pas de liste générale** des conversations dans le back-office, ni de recherche dans les messages.

## Découpage prévu

1. Migration additive : une table `conversation_reads_by_staff` (conversation, signalement, membre de l'équipe, date).
2. Permission `conversations.view_reported`, ajoutée au seeder des permissions, avec textes fr, en, de.
3. Le modèle `MemberReport` : `conversationsBetween()`, les conversations communes aux deux membres.
4. Le back-office :
   - sur le détail d'un signalement, le bloc « Conversations entre eux » (visible avec la permission) et les lectures
     enregistrées ;
   - une page de lecture d'une conversation, accessible seulement depuis un signalement dont les deux membres sont
     participants de cette conversation.
5. Textes fr, en, de ; tests (accès refusé sans la permission ou pour une conversation hors du signalement, super
   administrateur, lecture enregistrée, aucun message modifié ni marqué lu).

## Critères de succès

- Depuis un signalement, un membre de l'équipe qui a la permission voit les conversations entre les deux membres et les
  lit en entier ; sans la permission, le bloc n'apparaît pas et la page de lecture est refusée.
- Aucune conversation qui n'implique pas les deux membres du signalement n'est lisible, même en changeant l'adresse.
- Chaque lecture laisse une trace visible au détail du signalement.
- Lire une conversation ne change rien pour les membres : ni message lu, ni notification.
- Le super administrateur peut tout faire.
- L'app n'a pas besoin d'une nouvelle version.
- Les tests des modules Auth et Conversation passent.

## Questions ouvertes (défaut appliqué sans réponse)

- **Conversations de groupe** (un partenaire et ses administrateurs) où les deux membres sont présents avec d'autres :
  incluses (défaut), car l'échange en cause peut s'y trouver.
- **Pièces jointes et photos** des messages : affichées (défaut), comme le reste du fil.
- **Signalement déjà traité** : la lecture reste possible (défaut), pour revenir sur une décision.
- **Prévenir les membres** : un ajout aux conditions d'utilisation et à la politique de confidentialité (« en cas de
  signalement, l'équipe peut lire les messages échangés entre les membres concernés »), à rédiger de votre côté ; je
  ne touche pas aux textes légaux.

## Ce que j'ai décidé seul

- **Le journal des lectures** s'appelle `member_report_conversation_reads` et vit dans le module Auth, à côté des
  signalements : il dit qui a lu quelle conversation depuis quel signalement. Chaque ouverture de la page compte une
  lecture.
- **La permission n'est donnée à aucun rôle par défaut**, pas même Administrateur : elle s'accorde à la main. Il faut
  aussi pouvoir lire le signalement.
- **Le droit est vérifié avant d'enregistrer** : un refus ne laisse aucune trace de lecture.
- **Le nom d'une conversation** au back-office est celui que l'auteur du signalement voit sur sa carte de « Messages »
  (« Validation · Meubles Akwa », « Réservation de visite acceptée · Appartement… »).
- **Un seul onglet « Conversations »** sous le signalement (relation manager, à la demande « en faire une relation
  manager c'est mieux » puis « enlever donc "Conversations entre eux" ») : une ligne par conversation entre les deux
  membres, avec son sujet, son dernier message et sa dernière lecture par l'équipe (qui, quand, combien de lectures) ;
  la ligne ouvre la lecture. Plus de bloc dans le détail. Visible avec la permission.
- **Filtre « Avec qui »** (à la demande « l'option 2 », décision 2026-12-20-conversations-signalees-filtre-equipe) :
  « Entre eux seulement » par défaut (réservations, questions sur une annonce), « Avec l'équipe Stay » (validation d'un
  partenaire, abonnement), « Toutes ». Les questions sur une annonce remontent comme les autres échanges directs.
- **Pièces jointes** : les messages n'en ont pas aujourd'hui ; la question ne se pose pas.
- Le module Auth lit désormais les conversations (module Conversation) pour cet onglet.

## Ce qui a été fait

Migration `member_report_conversation_reads` (appliquée en local) ; permission `conversations.view_reported` (créée en
local) et ses textes fr, en, de ; `MemberReport::conversationsBetween()`, `conversationBetween()`,
`conversationReads()` ; règle `viewConversations` ; onglet « Conversations » (relation manager) sous le signalement, avec
les lectures ; page de lecture seule `/admin/member-reports/{signalement}/conversations/{uuid}` ; tests
(`ReportedConversationTest` : sans permission, avec, conversation d'un autre membre introuvable, rien de lu pour les
membres, super administrateur, filtre « Avec qui » avec une question sur une annonce). Suites Auth et Conversation : 423 tests verts. Les 22 conversations réelles du
signalement local (155 lignes) se lisent sans erreur sur MariaDB.

## Ce que je n'ai pas vérifié

- Le back-office à l'écran : le navigateur intégré refuse le certificat local de `yamo.ddev.site`.

## Ce qui reste en suspens

- L'ajout aux conditions d'utilisation et à la politique de confidentialité, à rédiger par l'humain.
- Donner la permission aux membres de l'équipe qui doivent lire ces conversations.
