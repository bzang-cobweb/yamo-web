# `2026-12-03` — Pas de « Modifier » sur la page des messages d'un partenaire

- **Type** : décision
- **Remplace en partie** : 2026-12-03-partenaire-page-de-gestion.md (son point « Modifier dans le menu »)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « détail messages faut il mettre aussi le lien
  modifier ? », puis « mais comment on sait ce qu'on modifie ? » et « du coup ça veut dire que ce lien n'est pas a sa
  place ». Propositions : dans le panneau « Info » (changement de l'app), seulement sur la carte, ou « Modifier le
  partenaire ». Réponses : « retirer modifier de la page des messages », puis « Mettre dans info » (fait : un bouton fixe
  en bas de la fiche, vérifié dans le simulateur), puis « annuler, enlever le bouton dans info ».
- **Ce qui est retenu** : la page des messages d'un partenaire n'a « Modifier » nulle part, même pour un
  administrateur : ni dans le menu ⋮ (« Info », « Membres », « Historique »), ni dans la fiche « Info ». « Modifier »
  reste dans le menu de la carte de « Mes partenaires ».
- **Motif** : sur une page de messages, « Modifier » ne dit pas ce qu'il modifie ; le bouton dans « Info », essayé, n'a
  pas été retenu.
- **Portée** : web (`AddPartnerToNotificationThread`, clé `partner.member.edit_menu` retirée des trois langues,
  `PartnerThreadTest`). Servi par le serveur : pas de redéploiement de l'app. Rien n'est changé dans l'app.
- **Tranché par** : l'humain (accord dans le chat).
