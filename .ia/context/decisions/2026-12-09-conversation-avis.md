Remplacée par : 2026-12-09-avis-sans-conversation.md


# `2026-12-09` — Les avis d'une demande ont leur conversation, « Avis »

Remplace (en partie) : 2026-12-09-sans-notifications-execution.md (les invitations à un avis, étapes de la conversation
de la demande)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « enlever les avis des demandes et faire une conversation
  topic "review" pour les commandes ». Réponses aux questions : « Offres → Avis », « Invitations + reviews », et les
  « commandes » sont les demandes.
- **Ce qui est retenu** :
  - Chaque demande a, à côté de sa conversation, celle de ses avis (sujet `review`, mêmes participants : le membre et le
    propriétaire), où vont : l'invitation du membre à donner son avis (avec le mot du propriétaire), celle du
    propriétaire à noter le membre, puis une étape à chaque avis donné ou modifié (« Avis du membre donné / modifié »,
    « Note du membre donnée / modifiée »), non lue chez l'autre. La conversation de la demande n'a plus d'étape d'avis.
  - Dans « Messages » : le sujet « Avis » sous « Concerne : Offres » ; sa carte, « Avis · le logement » ; sa page, la
    demande en tête, sous le titre « Avis ».
  - `booking:reset` vide aussi ces conversations.
- **Décidé seul** : une étape d'avis ne porte ni la note ni le texte (les avis restent à l'aveugle jusqu'à ce que les deux
  soient donnés) ; renvoyer le même avis sans changement n'ajoute pas d'étape ; on n'écrit pas dans la conversation des
  avis (pas d'« Écrire »).
- **Portée** : web (modules Conversation, Offer). App : aucun changement.
- **Tranché par** : l'humain
