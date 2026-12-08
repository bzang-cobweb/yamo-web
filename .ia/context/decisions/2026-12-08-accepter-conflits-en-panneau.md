Remplacée par : 2026-12-08-conflits-dans-la-note.md

# `2026-12-08` — « Accepter » une demande en conflit montre d'abord les conflits dans un panneau

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « depuis une réservation, quand le propriétaire accepte la
  demande il n'a pas la vision sur les éventuels conflits », puis « dans le détail d'une demande accepter une réservation
  en conflit doit ouvrir un panel avec la liste des réservations en conflit avec le bouton confirmer au bas du panel qui
  ouvre le formulaire. si pas de conflit, ouvre le formulaire directement », et « Oui, modifie l'app ».
- **Ce qui est retenu** :
  - Serveur : sur la page d'une demande en attente, chez le propriétaire, « Accepter » sert `menu:
    booking.{id}.conflicts`, `opens_in: sheet` quand d'autres demandes en attente la chevauchent ; sinon le formulaire,
    comme avant. Le sous-menu `booking.{id}.conflicts` : titre « 1 demande en conflit », une ligne « En acceptant, ces
    demandes qui chevauchent ses dates seront refusées. », une ligne par demande (le membre, « Séjour · du … au … »)
    vers sa page, en bas « Confirmer » (le formulaire d'acceptation, en panneau), `fit_content: true`.
  - App (capacités génériques) : un bouton du bas peut ouvrir un sous-menu en panneau (`menu` + `opens_in: sheet`) ;
    ce panneau montre le bouton du bas servi sous ses lignes, et son formulaire s'ouvre par-dessus ; il suit
    `fit_content` (sinon hauteur maximale, comme « Statistiques »).
- **Décidé seul** : sur les cartes du calendrier, « Accepter » garde le formulaire direct (les chevauchements s'y voient
  en rouge) ; le formulaire d'acceptation garde sa note « N autres demandes … seront refusées ».
- **Motif** : la demande.
- **Portée** : web (`BookingSpaceMenu`, traductions fr/en/de) ; app (`ProfileSubMenuScreen`, types) : une nouvelle
  version, accord donné.
- **Tranché par** : l'humain
