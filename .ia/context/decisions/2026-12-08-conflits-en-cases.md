Remplacée (en partie) par : 2026-12-08-conflits-a-cocher.md

# `2026-12-08` — « Accepter » : les demandes en conflit en cases cochées, à lire seulement

Remplace : 2026-12-08-conflits-dans-la-note.md (la liste dans la note)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « faire un champ checkbox liste pour les réservations en
  conflits » ; à la question « que veut dire cocher ? », il a choisi « Juste les montrer ».
- **Ce qui est retenu** : le formulaire d'acceptation sert, en premier champ, une liste de cases `conflicts`
  (`checkbox_group`) : libellé « 1 demande en conflit » / « 2 demandes en conflit », en aide du champ (« mettre le texte de la note sur le helper ») « Cette autre
  demande porte sur ces dates et sera refusée. » (ou « Ces 2 autres demandes … ») — « label du champ x demandes en
  conflit et le label actuel comme note du champ », même jour —, une case par demande, le membre sur une ligne et « Séjour · du 18 déc. 2026 au 21 déc. 2026 » dessous
  (« mettre le membre sur une ligne et les dates en dessous », même jour), toutes cochées,
  `readonly`. Toutes sont refusées en acceptant, comme avant ; la valeur envoyée est ignorée. Plus de note pour les
  conflits. Sans conflit, pas de cases.
- **Pas fait** : l'app rend une case `readonly` inactive mais pas grisée ; la griser demanderait une modification de
  l'app.
- **Motif** : la demande.
- **Portée** : web seulement (`BookingAcceptForm`). Rien dans l'app.
- **Tranché par** : l'humain
