# `2026-12-05` — Formulaire d'abonnement : « Pas affiché pour l'instant. » sans abonnement encore

Complète : 2026-12-05-formules-pas-encore-affiche.md

- **Type** : décision
- **Question posée** : « non affiché pas affiché pour l'instant au lieu de plus affiché pour l'instant lorsque l'offre n'a jamais eu d'abonnement ».
- **Ce qui est retenu** : la note du formulaire « Prolonger » / choisir un abonnement (`SubscriptionExtendForm::notice()`), hors de sa période d'affichage :
  - sans dates : « Pas encore affiché. » (inchangé) ;
  - fini (ou pas commencé) **sans aucun abonnement encore** (`hasNoSubscriptionYet()`) : « Pas affiché pour l'instant. » ;
  - fini après un abonnement : « Plus affiché pour l'instant. » (inchangé).
- **Motif** : « Plus » laisse croire à un abonnement passé ; demande de l'humain. Texte servi, aucune version de l'app.
- **Portée** : offres et partenaires ; `Subscribable` déclare `hasNoSubscriptionYet()` ; texte `subscription::subscription.form.not_subscribed` (fr, en « Not displayed for now. », de « Derzeit nicht angezeigt. »).
- **Corollaires** : `PartnerSpaceApiTest` (les trois notes).
- **Tranché par** : humain, 2026-12-05
