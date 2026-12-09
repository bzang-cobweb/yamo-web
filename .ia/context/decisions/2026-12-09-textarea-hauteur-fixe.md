# `2026-12-09` — Le champ texte long d'un formulaire a une hauteur fixe ; un texte long y défile

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « le champ textarea du formulaire a une taille fixe. on
  scroll si texte long ».
- **Ce qui est retenu** : dans l'app, un champ `textarea` d'un formulaire servi (« Écrire », le mot d'une demande, une
  description…) a une hauteur fixe d'environ quatre lignes (120 points) au lieu de grandir avec le texte ; au-delà, le
  texte défile dans le champ.
- **Décidé seul** : 120 points pour tous les champs `textarea` (avant : 96 au minimum, sans maximum) ; le compteur « n / N »
  reste sous le champ.
- **Portée** : app (`TextareaField`), modification demandée par l'humain. Web : aucun changement.
- **Tranché par** : l'humain
