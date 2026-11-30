# `2026-11-30` — Une action sous un formulaire peut se détacher de la précédente (`spaced`)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « j'aimerais augmenter l'espace au dessus du bouton try
  another way », puis, sur la manière : « ce n'est pas possible que ce soit une propriété de link ? » et « oui, fais-le
  avec spaced() ».
- **Ce qui est retenu** :
  - `FormAction::spaced()` (paquet form) : l'action est servie avec `spaced: true`, absent sinon.
  - L'app laisse au-dessus d'une action `spaced` l'écart des champs du formulaire (`Spacing.three`, 16), au lieu de
    l'écart serré des actions (`Spacing.one`, 4, décision 2026-11-30-liens-resserres). Un oui/non, pas une valeur :
    l'app garde la main sur l'écart.
  - Le bouton « Essayez autrement », sous le code de connexion, est `spaced` (décision
    2026-11-30-essayer-une-autre-methode).
- **Motif** : la demande. Une propriété explicite, choisie par chaque formulaire, plutôt qu'une règle automatique.
- **Portée** : web (`packages/form/src/Support/FormAction.php`, `Modules/Auth/app/Forms/CodeForm.php`) ; app
  (`features/form/components/FormActions.tsx`, `features/form/types`).
- **Corollaires** : aucun autre.
- **Tranché par** : l'humain (demande dans le chat)
