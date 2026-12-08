Remplacée par : 2026-12-08-conflits-en-cases.md

# `2026-12-08` — Les demandes en conflit sont nommées dans la note de « Accepter », plus de panneau

Remplace : 2026-12-08-accepter-conflits-en-panneau.md (le panneau des conflits ; la capacité de l'app reste)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « est-ce qu'il ne faut juste pas mettre la liste des
  réservations en conflit dans la note du formulaire ? » ; recommandation de Claude (une étape au lieu de deux) ;
  réponse : « Oui, dans la note ».
- **Ce qui est retenu** : « Accepter » ouvre toujours le formulaire directement. Sa note, quand d'autres demandes en
  attente chevauchent les dates : « Cette autre demande porte sur ces dates et sera refusée : » (ou « Ces 2 autres
  demandes … »), puis une ligne par demande : « • demo.visiteur2 · Séjour · du 18 déc. 2026 au 21 déc. 2026 ». Le
  sous-menu `booking.{id}.conflicts` disparaît.
- **Décidé seul** : l'app garde la capacité d'ouvrir un sous-menu en panneau depuis un bouton du bas (sans usage).
- **Motif** : la demande.
- **Portée** : web seulement (`BookingAcceptForm::notice`, `BookingSpaceMenu`, traductions fr/en/de). Rien dans l'app.
- **Tranché par** : l'humain
