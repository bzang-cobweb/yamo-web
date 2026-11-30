# `2026-11-30` — Les liens sous un formulaire sont plus serrés

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « diminuer l'espace entre le lien conditions
  d'utilisation et politique de confidentialité ».
- **Ce qui est retenu** : les actions servies sous un formulaire (`after_submit`) sont regroupées dans un bloc dont
  l'écart est `Spacing.one` (4), au lieu de l'écart des champs (`Spacing.three`, 16). Cela vaut pour tous les
  formulaires, par exemple les liens sous le code.
- **Motif** : la demande. Une règle pour tous les liens plutôt qu'un cas pour ces deux-là.
- **Portée** : app (`features/form/components/FormActions.tsx`).
- **Corollaires** : aucun autre.
- **Tranché par** : l'humain (demande dans le chat) ; la portée à tous les formulaires, par l'agent
