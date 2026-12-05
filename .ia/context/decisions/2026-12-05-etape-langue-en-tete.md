# `2026-12-05` — Une étape d'offre avec un texte à traduire commence par le choix de la langue

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « si un formulaire a un champ à traduire mettre le choix de
  la langue à la première étape ».
- **Ce qui est retenu** :
  - le formulaire d'une seule étape d'une offre (« Informations » de sa page) commence par « Dans quelle langue
    modifiez-vous cette annonce ? » quand l'étape a un texte saisi par langue (titre, description, indication, blocs
    d'informations, attributs traduits du domaine) et que l'app propose plusieurs langues ; sans texte à traduire (prix,
    photos…), pas de choix ; le formulaire entier garde son étape « Langue » en premier, et le formulaire d'un partenaire
    faisait déjà ainsi ;
  - enregistrée dans une langue, une étape ne crée aucune « traduction » des textes hors de l'étape : ils reprennent le
    texte de cette langue seulement, sans repli sur une autre (`OfferForm::keptInput()`).
- **Motif** : traduire une partie d'une offre sans repasser par le formulaire entier, et sans copier le français dans
  les autres langues.
- **Portée** : `OfferForm` (`fields`, `translatableNames`, `keptInput`, `exactTranslation`), `OfferSpaceApiTest`. Aucun
  changement de l'app.
