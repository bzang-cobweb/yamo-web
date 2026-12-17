# `2026-12-16` — Formulaire « Abonnement » d'un partenaire : sans note

- **Type** : décision
- **Question posée** : « enlever la note du formulaire abonnement d'un partenaire » (humain, chat du 2026-12-16).
- **Décision** : le formulaire « Abonnement » d'un partenaire n'a plus de note (« Affiché jusqu'au … », « Pas encore
  affiché. », « Plus affiché pour l'instant. »…) : son affichage est en pastille sur sa page (décision
  2026-12-16-page-partenaire-pastilles). Restent son nom sous le titre du panneau, le texte sur l'abonnement et les
  formules. « Prolonger ce pack » garde sa note.
- **Remplace** : pour un partenaire, 2026-12-04-prolonger-note-par-type, 2026-12-05-formules-pas-encore-affiche et
  2026-12-05-pas-affiche-sans-abonnement.
- **Mécanisme** : `SubscriptionExtendForm::notice()`, `null` pour un partenaire.
- **Portée** : serveur seulement ; tests `SubscriptionTest`, `PartnerSpaceApiTest`.
- **Tranché par** : humain.
