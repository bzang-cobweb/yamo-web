# `2026-12-25` — « Règle d'annulation » revient dans l'annonce, en jours, 1 par défaut

Remplace (en partie) : 2026-12-25-annulation-jusqu-a-la-veille.md (le client n'annule plus toujours jusqu'à la veille)

- **Type** : décision
- **Demande de l'humain** : « remettre le champ règle d'annulation obligatoire avec la possibilité de saisir combien de jours par
  défaut 1 » (chat du 2026-12-25).
- **Ce qui est retenu** : `cancel_days`, obligatoire, 1 par défaut : jusqu'à combien de jours avant l'arrivée le client peut annuler un
  séjour accepté. Passé ce délai, il ne peut plus.
- **Décidé seul** :
  - séjours (locations meublées) seulement ; une visite s'annule jusqu'à la veille ;
  - l'annonceur annule toujours jusqu'à la veille, car le client doit savoir que le logement n'est plus disponible ;
  - 30 jours au plus ;
  - la règle est figée dans la réservation à la demande (copie de l'annonce) ; une annonce ou une réservation sans valeur : 1.
- **Les mots** : la page de l'annonce et « Réserver » disent toujours le nombre de jours, « jusqu'à 1 jour avant l'arrivée », jamais « la
  veille » (l'humain, 2026-12-25).
- **Le libellé** : « Annulation », plus « Règle d'annulation », dans le formulaire et sur la page de l'annonce (l'humain, 2026-12-25 :
  « renommer partout règle d'annulation par annulation »).
- **Inchangé** : le délai d'une annulation « tardive » (48 heures, back-office).
- **Portée** : web seulement ; conditions d'utilisation à relire par le juriste.
- **Tranché par** : l'humain (le champ) ; session (le reste).
