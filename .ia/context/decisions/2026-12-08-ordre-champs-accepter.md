# `2026-12-08` — « Accepter » : les listes de demandes d'abord, le message ensuite

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « quel est le meilleur ordre des champs ? ».
- **Ce qui est retenu** (recommandation de Claude, appliquée) : d'abord la liste qui décide du sort des autres demandes
  (« N demandes en conflit » à refuser pour un séjour, ou les autres visites du jour à accepter aussi), puis
  « Message », qui part à toutes les demandes acceptées : on choisit à qui il s'adresse avant de l'écrire. Un séjour
  n'a jamais les deux listes (les visites ne se chevauchent pas).
- **Motif** : la question ; le message vaut pour chaque visite acceptée en plus.
- **Portée** : web seulement (`BookingAcceptForm::fields`).
- **Tranché par** : Claude, à la question de l'humain
