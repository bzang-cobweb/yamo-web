# `2026-12-01` — `ProfileFormSheet` devient `FormSheet`, rangé avec les formulaires

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « renommer ProfileFormSheet par un nom générique vu qu'il
  peut être utilisé partout ».
- **Ce qui est retenu** : le panneau d'un formulaire servi s'appelle `FormSheet` et vit dans
  `mobile/src/features/form/components/FormSheet.tsx` (avant : `features/auth/components/ProfileFormSheet.tsx`) ; son
  lecteur de lien `profileFormLink` devient `formLink` ; son identifiant de test par défaut `form-sheet`. Le comportement
  ne change pas. Ses utilisateurs : la fiche d'une offre (avis), le bouton de section (« Envoyer un message »), la page
  d'une notification, le panneau d'une liste (`ListSheet`). Les décisions antérieures gardent l'ancien nom.
- **Motif** : la demande ; le panneau sert partout, pas seulement au profil.
- **Portée** : app seulement.
- **Tranché par** : l'humain (demande dans le chat)
