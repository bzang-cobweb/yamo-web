Remplacée (en partie) par : 2026-12-08-avis-bouton-tant-que-pas-donne.md

# `2026-12-08` — Le bloc « Votre avis » est là même avant l'avis, pour le donner

Remplace (en partie) : 2026-12-08-bloc-avis-modifiable.md (le bas de page gardait « Laisser un avis »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « mettre le bloc votre avis même si l'avis n'existe pas
  encore avec le lien pour le créer ou soit le modifier ».
- **Ce qui est retenu** : sur la page d'une demande, dès qu'un avis peut être donné (séjour terminé, dans la règle), le
  bloc « Votre avis » s'affiche avec « Laisser un avis » (membre) ou « Laisser votre avis » (propriétaire) dessous, et
  ouvre le formulaire dans un panneau. Donné : « Votre avis (note) », le commentaire, et le même lien pour le modifier.
  Figé : une simple ligne. Ni donné ni possible : pas de bloc. Le bas de page n'a plus de bouton d'avis.
- **Icône** : aucune (« enlever l'icone sur votre avis », après un essai avec l'étoile).
- **Décidé seul** : la page courte du calendrier porte le même bloc ; les cartes du calendrier, qui reprennent les
  boutons du bas, n'ont plus « Laisser votre avis » : la carte ouvre la page courte, où est le bloc.
- **Motif** : la demande.
- **Panneau** : « modifier et donner un avis s'ouvre toujours dans un panel avec hauteur adaptée ». Le bloc sert
  `opens_in: sheet` ; l'app ouvre désormais un lien de formulaire servi ainsi dans un panneau, à la hauteur que sert
  le formulaire (`ProfileMenuLinks` `onOpenForm`, `ProfileSubMenuScreen`). Les deux formulaires d'avis servent déjà
  `fit_content`.
- **Portée** : web (`BookingSpaceMenu`) ; app (`ProfileMenuLinks`, `ProfileSubMenuScreen`, une nouvelle version).
- **Tranché par** : l'humain (demande dans le chat)
