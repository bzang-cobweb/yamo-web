# `2026-12-25` — Retrouver un fil n'écrit plus ses participants

- **Type** : décision
- **Demande de l'humain** : « ok » à la correction proposée (chat du 2026-12-25).
- **Constat** : `ConversationService::for` réécrivait les participants à chaque appel, même à la lecture d'une page ; deux
  demandes au même instant échouaient (MariaDB, erreur 1020 « Record has changed since last read »).
- **Ce qui est retenu** : seuls un participant manquant ou un rôle changé sont écrits.
- **Portée** : tous les fils (réservations, questions, packs, partenaires, signalements, mesures). Rien dans l'app.
- **Tranché par** : l'humain.
