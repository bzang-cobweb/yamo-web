Remplace : 2026-12-10-demande-dates-en-attente.md, 2026-12-09-carte-demande-statut.md

# `2026-12-10` — Carte d'une demande : le sous-titre du fil à la place de l'étape

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « reprendre ce sous-titre dans les cards messages
  demandes et demandes reçues à la place de la step ».
- **Décision** : sur la carte d'une demande (« Messages », « Demandes reçues », calendrier), sous la personne, le titre
  de l'offre, puis le type et ses dates, comme le sous-titre de son fil : « Séjour du 1 déc. 2026 au 4 déc. 2026 »,
  « Visite le 11 déc. 2026 ». L'étape (« Demande de séjour acceptée »…) n'y est plus ; la ligne de dates à part de
  « Demandes reçues » non plus.
- **Motif** : la demande ; une même ligne sur la carte et dans le fil.
- **Portée** : serveur seulement (`Booking::conversationCard` et `threadSubtitle`, `OfferRequestItem`).
- **Corollaires** : la carte ne dit plus où en est la demande. Pas de pastille de statut pour le dire : les cartes de
  « Messages » parlent aussi d'autres choses (partenaires, abonnements) aux statuts différents (l'humain : « non pas de
  pastille parce que les messages n'ont pas les mêmes statuts »). Le statut s'écrit en texte au bout de la ligne des
  dates, avec les mots de la pastille du fil : « Séjour du 1 déc. 2026 au 4 déc. 2026 · Acceptée », « … · Terminée »
  (l'humain : « Oui, en texte ») ; rien pour une demande en attente de réponse (l'humain : « pour en attente ne pas
  rajouter le texte »). Le sous-titre du fil, lui, n'a pas le statut : sa pastille le donne.
- **Tranché par** : l'humain.
