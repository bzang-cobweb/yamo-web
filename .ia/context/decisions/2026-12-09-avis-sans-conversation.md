Remplacée en partie par : 2026-12-10-mes-avis.md (« Avis à donner » devient « Mes avis »)


# `2026-12-09` — Les avis n'ont plus de conversation : des alertes, et « Avis à donner » calculé

Remplace : 2026-12-09-conversation-avis.md, 2026-12-09-fil-avis-laisser-un-avis.md
Remplace en partie : 2026-12-09-avis-lien-direct-email.md (la cible du bouton)

- **Type** : décision
- **Question posée** : contrat `specs/2026-12-09-avis-sans-conversation.md`, validé le 2026-12-09 (décision
  2026-12-09-contrat-avis-sans-conversation).
- **Ce qui est retenu** :
  - Plus de sujet `review` ni d'étape d'avis : inviter (tâche du soir ou propriétaire), donner ou modifier un avis
    n'écrit rien dans une conversation. Les dates d'invitation restent sur la demande ; le mot du propriétaire part
    dans l'e-mail et le SMS, il n'est plus gardé. La migration `2026_12_22_100000_delete_review_conversations` supprime
    les conversations « review » (le retour arrière n'en recrée pas).
  - Le bouton des deux e-mails d'invitation ouvre la page de la réservation (`/open/profile/menu/booking.<id>`).
  - Une seule règle, `BookingSpaceMenu::reviewButton`, appliquée par `ReviewsToGive` (une requête ramène les candidats,
    la règle tranche) : le bouton de la page de la réservation, la liste et les nombres.
  - Le membre : « Avis à donner » dans le menu de son espace, après « Mes réservations », seulement s'il y en a, « 1
    séjour terminé » dessous ; il ouvre « Mes réservations » filtrée (filtre caché `reviews`), titrée « Avis à donner ».
  - Le propriétaire : « N avis à donner » de l'entrée « Avis » de la page de son offre suit la règle (une fois l'avis du
    membre donné), au lieu de « sans sa note ».
  - Un point sur l'onglet de l'espace tant qu'un avis est dû : `GET /v1/auth/me/attention` (`ProfileMenuLinks::attention`,
    un lien du menu déclare ce qui y attend le compte), lu par l'app comme la pastille de « Messages ».
- **Décidé seul** : le point est sur l'onglet de l'espace (l'icône du logo) et non sur celui du profil : les liens des
  modules, dont « Avis à donner », y sont servis depuis le 2026-12-01 ; un point sur le profil mènerait à une page qui
  ne les montre pas.
- **Portée** : web (Conversation, Offer, Auth) ; app : le point de l'onglet (`(tabs)/_layout.tsx`,
  `useProfileAttention`, `ProfileMenuService.attention`), accordé par la validation du contrat.
- **Tranché par** : l'humain (contrat), Claude (l'onglet du point)
