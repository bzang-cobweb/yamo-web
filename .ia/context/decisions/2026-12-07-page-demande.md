# `2026-12-07` — La page d'une demande, à part de sa discussion

Remplace (en partie) :
- 2026-11-21-reservation-comme-notification (la carte d'une demande ouvrait sa dernière notification) ;
- 2026-12-04-messages-demande et 2026-12-02-repondre-sur-la-demande (les décisions prises dans le fil) ;
- 2026-12-07-avis-proprietaire-page-demande (le bouton d'avis dans le fil) ;
- 2026-12-07-fil-demande-supprime-apres-cloture (la page réduite `offer.booking.summary`).

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « il faut faire une page de detail d'une demande avec le
  détail de la demande (avec les boutons annuler, refuser, accepter, laisser un avis selon les règles) et un lien
  discussion pour voir la discussion ». Proposition acceptée : « Oui, applique-les ».
- **Ce qui est retenu** :
  - **La page d'une demande** (`BookingSpaceMenu`, sous-menu servi `booking.{id}`, `/profile/menu/booking.12`) :
    - l'en-tête : photo et titre du logement, « Séjour · du … au … », pastille du statut ;
    - « Discussion » : le fil (étapes et messages), ses non lues en deuxième ligne. S'il a été supprimé, une ligne le
      dit ;
    - les lignes de la demande, à lire, celles d'« Info » pour le lecteur, puis son message et son avis donné ;
    - en bas, selon les règles :

      | Qui, quand | Bouton | Second bouton |
      |---|---|---|
      | Propriétaire, en attente | Accepter | Refuser |
      | Membre, en attente | Modifier | Annuler |
      | Membre, acceptée et annulable | Annuler | — |
      | Propriétaire, séjour terminé | Laisser / Modifier votre avis | — |
      | Membre, séjour terminé (pas une vente) | Laisser un avis / Modifier mon avis | — |

    - le menu ⋮ : « Voir la page publique » du logement, « Inviter à donner un avis » (propriétaire, tant que c'est
      possible) ;
    - seuls le membre et le propriétaire l'ouvrent (404 sinon).
  - **Elle s'ouvre depuis** les cartes de « Mes réservations », de « Réservations reçues », du calendrier et d'« Avis ».
  - **La discussion** (page de la notification) ne garde que « Écrire » en bas, « Info », les encadrés (statut, avis)
    et « Voir la demande » dans son menu ⋮.
  - **La page réduite** (`BookingSummaryForm`) est retirée : la page de la demande la remplace.
  - **App** (accord de l'humain) : le bouton du bas d'un sous-menu accepte un second bouton servi
    (`footer.secondary`), à gauche, bordé, rouge s'il est destructif (`ProfileSubMenuScreen`).
- **Motif** : séparer la demande (ce qu'elle est, ce qu'on peut en faire) de la conversation.
- **Décidé seul** :
  - Les lignes portent un lien seulement vers un écran de l'app (offre, page du membre). Le téléphone, l'e-mail et
    l'itinéraire restent dans « Info » de la discussion.
  - Chacun voit son propre avis sur la page.
- **Portée** :
  - Web : `BookingSpaceMenu`, `OfferServiceProvider`, `BookingThreadDetailsService`, listes des demandes, textes
    fr/en/de, tests.
  - App : `ProfileSubMenuScreen`, types, test.
- **Tranché par** : l'humain
