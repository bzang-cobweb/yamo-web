# `2026-12-07` — Page d'une demande : les informations regroupées en blocs

Complète : 2026-12-07-page-demande.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « la page de détail réservation est trop longue,
  regrouper les informations ».
- **Ce qui est retenu** : après « Discussion », les lignes de la demande en quatre blocs. Chaque bloc a un titre, et
  dessous une ligne « libellé : valeur » par information :
  - **Dates** : arrivée, départ (ou la visite), personnes, durée, disponibilité ;
  - **Adresse** : l'adresse seule ;
  - **Membre** (vers sa page) chez le propriétaire, **Contact** chez le membre : le nom, le téléphone, l'e-mail, ou
    « Coordonnées : visibles une fois la demande acceptée » ;
  - **Prix** : prix, charges, caution, avance, total ;
  - puis son avis donné.
- **Retiré de la page** :
  - la ligne « Offre », déjà dans l'en-tête ;
  - WhatsApp, puisque le téléphone suffit ;
  - le message de la demande, qui est dans la discussion.
- **Motif** : la demande. Une vingtaine de lignes deviennent cinq ou six blocs.
- **Portée** : web (`BookingSpaceMenu`, textes `booking.space` fr/en/de, `BookingThreadTest`). Rien dans l'app : une
  ligne à lire garde tout son texte, retours à la ligne compris.
- **Tranché par** : l'humain (demande) ; session (le découpage)
