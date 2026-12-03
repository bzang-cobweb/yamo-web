# `2026-12-03` — Plus de paiement des partenaires

- **Type** : décision
- **Remplace** : 2026-11-23-paiement-partenaires.md, 2026-11-24-partenaire-attente-paiement-commande.md
- **Remplace en partie** : 2026-11-24-partenaire-note-creation.md (la note « … et confirmer le paiement »),
  2026-11-24-partenaire-attente-paiement.md (« jusqu'au … » seulement le paiement appliqué)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « enlever aussi pour le partenaire. offre et partenaire
  doivent utiliser ce trait » ; question : enlever tout le paiement partenaire (réglage, commande d'attente de paiement,
  note) ou rien de plus ; réponse : « Tout le paiement partenaire ».
- **Ce qui est retenu** :
  - Plus de réglage « Appliquer le paiement pour les partenaires » (page Application) : colonne
    `settings.partner_payment_required` supprimée, `Setting::partnerPaymentRequired()` retiré.
  - Plus de commande `partner:await-payment` ni de tâche planifiée : aucun partenaire ne passe plus « En attente de
    paiement » automatiquement. Le statut reste dans la liste, posé à la main au back-office, avec sa notification.
  - La note du formulaire à la création : « Nous allons d'abord valider vos données avant d'afficher ce partenaire sur
    l'application. », toujours. À la modification, affiché avec une date de fin : « … jusqu'au … ».
  - Un partenaire est affiché selon son statut et sa période d'affichage (décision 2026-12-03-periode-affichage-toujours).
- **Motif** : la demande ; la période d'affichage suffit.
- **Portée** : web (migration `2026_12_10_100000_drop_partner_payment_required_from_settings`, `Setting`,
  `SettingResource`, `routes/console.php`, `PartnerServiceProvider`, `PartnerForm::notice`, traductions `settings`
  et `partner` des trois langues ; `AwaitPartnerPaymentsCommand` et son test supprimés ; tests `ApplicationTest`,
  `MyPartnerApiTest`, `PartnerApiTest`). Le paiement des propriétaires (`payment_required`) reste. Migration jouée en
  local ; à jouer à la mise en production.
- **Tranché par** : l'humain (réponse à la question).
