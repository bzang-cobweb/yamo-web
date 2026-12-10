# `2026-12-10` — Accepter / Refuser : le client en une ligne

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10, a retenu le point 4 des améliorations (le profil du client
  avant de répondre) ; exécuté en mode nuit.
- **Décision** : dans « Accepter » et « Refuser », sous l'offre, les dates (et pour un séjour les voyageurs et le total),
  une ligne sur le client : « 4,3 (1) comme voyageur · 6 séjours · Identifié · Membre depuis nov. 2026 ». La note
  n'apparaît que s'il en a une, « Identifié » que s'il l'est. Mêmes données que sa page de membre (`MemberProfile`).
- **Motif** : décider sur qui l'on accueille, comme Airbnb (note, vérification, ancienneté).
- **Portée** : serveur seulement (`MemberProfile::summary`, `BookingAcceptForm`, `BookingRefuseForm` ; textes
  `member.summary_*`).
- **Tranché par** : l'humain (le point), session de nuit (la forme : une ligne de plus sous l'en-tête).
