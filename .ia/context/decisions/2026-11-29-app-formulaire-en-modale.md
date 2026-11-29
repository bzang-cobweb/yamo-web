# `2026-11-29` — App : un formulaire du profil et son code s'ouvrent dans une vraie modale, fermée par la croix

Remplace en partie : 2026-11-28-app-page-du-code.md (la croix du code ne fermait que la page du code)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29.
  - Sa question : « pourquoi si je ferme la fenêtre code de confirmation je retourne sur le formulaire et pas dans la
    liste ».
  - Ses précisions : « j'ai appuyé sur la croix pour fermer pas sur la flèche retour », puis « ok fais la solution 1 avec
    la vraie modale ».
  - Sur la première page : « le retour normalement c'est quand j'ai passé la première étape non ? ».
- **Ce qui est retenu** :
  - **La modale.** Le formulaire du profil (`/profile/[form]`) et la page du code (`/profile/code`) sont rangés dans le
    groupe `src/app/profile/(modal)/`. Ce groupe a sa propre pile (`_layout.tsx`), présentée en modale
    (`presentation: 'modal'`) par la pile principale. Les adresses ne changent pas.
  - **Le code.** Il s'ouvre dans la modale du formulaire. Ouvert depuis une carte ou depuis le menu du haut d'une
    liste, il forme seul sa modale.
  - **La croix.** Celle de la page du code ferme toute la modale, et l'on revient à l'écran qui l'a ouverte
    (`useModal().close`, `shared/navigation/modal.ts`). Rien n'est validé.
  - **Les autres façons de revenir.** Le geste de retour revient au formulaire. Le glissement vers le bas ferme la modale.
  - **La première page de la modale.** Elle a une croix qui ferme la modale, et pas de flèche
    (`BackHeader` `onDismiss`).
  - **La flèche.** Elle apparaît à partir de la page suivante (un formulaire ouvert depuis un autre, dans la modale) et
    à la 2e étape d'un formulaire à étapes. Dans ce dernier cas, la croix ferme la modale.
- **Motif** : la croix veut dire « quitter ». Une modale à sa propre pile sait d'elle-même où l'on revient, sans
  compter les pages.
- **Portée** : app.
  - Navigation : `src/app/_layout.tsx`, `src/app/profile/(modal)/`, `shared/navigation/modal.ts`.
  - Écrans : `features/auth/screens/CodeScreen.tsx`, `ProfileFormScreen.tsx`, `shared/components/BackHeader.tsx`.
  - Tous les formulaires du profil s'ouvrent désormais en modale, y compris depuis la fiche d'une offre (modifier,
    avis).
- **Corollaires** :
  - Fermer sans code ne fait rien de plus qu'avant. Un numéro ajouté reste enregistré, non vérifié (décision
    2026-11-28-numero-enregistre-avant-le-code), et la liste rechargée au retour le montre.
  - Sur Android, la présentation en modale est une animation. Le bouton retour revient d'abord dans la modale.
- **Tranché par** : l'humain (demandes dans le chat)
