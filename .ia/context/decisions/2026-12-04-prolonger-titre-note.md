Remplacée en partie par : 2026-12-04-prolonger-note-par-type.md (la note dans les mots du type)

# `2026-12-04` — « Prolonger » : le nom en titre, la fin d'affichage en note

- **Type** : décision
- **Complète** : 2026-12-04-formules-abonnement.md, 2026-12-04-abonnements-en-cartes.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « dans le formulaire prolonger, le titre du panel reste le
  nom de l'offre ou du partenaire. la date de fin d'affichage dans le champ note du formulaire ».
- **Ce qui est retenu** : le panneau « Prolonger » a pour titre le nom de l'offre ou du partenaire (« Studio meublé à
  Akwa », plus « Prolonger « … » ») ; sa fin d'affichage est la note du formulaire (« Affiché jusqu'au 4 décembre
  2026. », ou « Plus affiché pour l'instant. ») ; la description garde seulement comment se paie un abonnement payant.
- **Motif** : la demande.
- **Portée** : web : `SubscriptionExtendForm::title()`, `notice()`, `description()` ; traduction `form.title` retirée ;
  test `SubscriptionTest`. Servi par le serveur, sans redéploiement de l'app.
- **Tranché par** : l'humain (demande dans le chat).
