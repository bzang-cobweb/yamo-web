# « Prolonger ce pack » : son nom sous la barre, sans note, à gauche

- **Date** : 2026-12-18
- **Statut** : active
- **Tranché par** : demande de l'humain (v1), exécutée en mode nuit
- **Demande** : « Formulaire prolonger pack mettre le nom du pack comme sous-titre du panel, enlever la note et texte
  aligné à gauche ».

## Décision

`subscription.extend?record=pack.{id}` : le nom du pack (`displayLabel`) en `navigation_subtitle`, plus de titre ni de
sous-titre dans le contenu, plus de note (sa fin est dans ses pastilles), texte aligné à gauche (`title_align: start`),
comme le formulaire d'un partenaire.
