# `2026-12-02` — Calendrier d'une offre : les demandes du jour en lignes d'agenda

- **Type** : décision
- **Remplace en partie** : 2026-11-22-calendrier-carte-demandes-recues.md (les cartes de « Demandes reçues » dans le
  calendrier)
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « la page détail calendrier doit traiter que du
  calendrier pas des messages ? qu'en penses-tu ? » ; proposition : des lignes d'agenda (le planning), l'échange sur la
  page de la demande ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** :
  - Le jour choisi du calendrier d'une offre sert `entries` : par demande, le nom du membre, le type et les dates, le
    statut (libellé et teinte), le lien vers la page de la demande. Ni message, ni date de message, ni bouton.
  - App : une ligne par demande, un trait de la couleur du statut à gauche, le nom en gras, les dates dessous (deux
    lignes au besoin), le statut à droite dans sa couleur ; la ligne ouvre la demande.
  - `items` (les cartes) reste servi pour une app qui ne connaît pas `entries`.
- **Motif** : le calendrier montre le planning ; la page de la demande sert à échanger et à décider.
- **Portée** : web (`OfferCalendar`, `OfferCalendarApiTest`) ; app (`OfferCalendarScreen`, types, test).
- **Tranché par** : l'humain (accord dans le chat) ; la forme de la ligne : décidé seul.
