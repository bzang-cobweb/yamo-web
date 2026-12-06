# `2026-12-06` — Une étape ouverte seule : conditions tranchées par le serveur

Complète : 2026-12-05-page-offre-etapes.md, 2026-12-06-vente-mecanique.md

- **Type** : décision (correctif)
- **Question posée** : « Terrain lien prix il n'y a que le statut ».
- **Constat** : une étape ouverte seule (« Informations » de l'offre) ne sert que ses champs. Une condition sur un champ hors de l'étape (« Louer ou vendre », type de location) était servie telle quelle ; l'app, qui ne reçoit pas ce champ, la lisait vide : « Prix » d'une vente ne montrait que le statut ; « Prix et disponibilité » cachait aussi charges, caution, avance et disponibilité, et le loyer d'une meublée gardait l'unité « / mois ».
- **Ce qui est retenu** : `Field::settledFor($present, $values)` (package `form`) tranche toute condition sur un champ absent avec les valeurs de l'enregistrement : condition d'affichage remplie retirée, non remplie → champ non servi ; « obligatoire si » → obligatoire ou facultatif ; unité dépendante → l'unité. `OfferForm::fields()` l'applique à une étape seule. La validation de l'étape suit les mêmes champs ; un champ non servi garde sa valeur (`keptInput`).
- **Motif** : règle générale « l'app ne lit que ce qu'on lui sert » ; une seule place, le package, pour tout formulaire d'enregistrement par étape.
- **Portée** : `packages/form/src/Support/Field.php`, `Modules/Offer/app/Forms/OfferForm.php`, `OfferSpaceApiTest`.
- **Tranché par** : session, sur signalement de l'humain, 2026-12-06
