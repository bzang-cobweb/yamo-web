# `2026-12-02` — « Rendre indisponible » plutôt que « Bloquer »

- **Type** : décision
- **Remplace en partie** : 2026-12-02-calendrier-sans-erreur.md (« Bloquer le … »), 2026-12-02-legende-statuts.md
  (« Bloqué »)
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « le texte du bouton bloquer le mercredi 9 décembre peut
  se comprendre comme bloquer ce jour là pour ces demandes donc ne plus accepter d'autres demandes autres que celles
  là ».
- **Ce qui est retenu** : un jour bloqué ne peut plus être demandé, et ses demandes en attente ne peuvent plus être
  acceptées (`BookingService::answer`, `accept_unavailable`). Les textes le disent : « Rendre indisponible le
  mercredi 9 décembre », sa confirmation « … ? Plus personne ne pourra le demander, et les demandes en attente ce
  jour-là ne pourront plus être acceptées. », « Rendre disponible le … », « Jour rendu indisponible. », « Jour de
  nouveau disponible. » ; légende et pastille « Indisponible » (en : Unavailable ; de : Nicht verfügbar).
- **Motif** : « bloquer » pouvait se lire « réserver ce jour pour ces demandes », l'inverse de ce qui se passe.
- **Portée** : web (textes `offer::booking.calendar`, `OfferCalendarApiTest`) ; app (données du test seulement).
- **Tranché par** : l'humain (signalement) ; les mots : décidé seul.
