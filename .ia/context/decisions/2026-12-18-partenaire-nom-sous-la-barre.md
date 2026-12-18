# Panneaux d'un partenaire : son nom sous la barre

- **Date** : 2026-12-18
- **Statut** : active
- **Tranché par** : demande de l'humain (v1), exécutée en mode nuit
- **Demande** : inviter un membre, quitter, supprimer le partenaire : son nom en sous-titre du panneau ; « Historique » et
  « Statistiques » : son nom en sous-titre, la hauteur du panneau à son contenu.

## Décision

- `partner.invite` : « Inviter un membre » passe du contenu à la barre (`navigation_title`), son nom dessous ;
- `partner.leave`, `partner.delete` : son nom passe du titre du contenu à `navigation_subtitle` ;
- sous-menus `partner.{id}.history` et `.stats` (en panneau) : `subtitle` = son nom, `fit_content: true` (capacité
  existante du panneau d'un sous-menu).
