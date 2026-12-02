# `2026-12-02` — « Info » d'une demande acceptée : WhatsApp et l'itinéraire

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « 1,2,3,4 et 5 » parmi les pistes proposées (celles-ci :
  les 3 et 4 ; l'ajout dans l'app était annoncé).
- **Ce qui est retenu** :
  - Après le téléphone, une ligne « WhatsApp : Écrire », lien `https://wa.me/{chiffres du numéro}`, pour les deux
    parties une fois la demande acceptée (`BookingThreadDetailsService::contactLines`, textes `lines.whatsapp*`).
  - Acceptée : l'adresse est un lien vers l'itinéraire (`https://www.google.com/maps/search/?api=1&query=…`).
  - App : `SummaryLineRow` ouvre hors de l'app ces deux formes de lien, en plus de `tel:` et `mailto:` ; toute autre
    adresse web reste refusée.
- **Motif** : joindre l'hôte et s'y rendre en un geste ; WhatsApp est le moyen courant au Cameroun.
- **Portée** : web (`BookingThreadDetailsService`, textes, `BookingThreadTest`) ; app (`SummaryLines`, test).
- **Tranché par** : l'humain (choix dans le chat) ; Google Maps, le libellé « Écrire » : décidé seul.
