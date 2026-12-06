# `2026-12-06` — Validité d'une invitation de partenaire, réglée dans le back-office

- **Type** : décision
- **Question posée** : « partenaires membres envoyer l'invitation ou règle-t-on les 14 jours ? » ; constat : fixés dans le code (`PartnerInvitation::DAYS`) ; « Oui, un réglage ».
- **Ce qui est retenu** : réglage `partner_invitation_days` (Réglages → onglet Partenaires, « Validité d'une invitation de partenaire », 1 à 365 jours ; vide : 14). Il fixe l'expiration d'une nouvelle invitation et de la relance d'une invitation ouverte, et le nombre de jours cité dans le formulaire « Inviter », l'e-mail/SMS au contact et la notification reçue. Les invitations déjà envoyées gardent leur date. `PartnerInvitation::DAYS` devient `PartnerInvitation::days()` (lit `Setting::partnerInvitationDays()`).
- **Motif** : demande de l'humain ; même modèle que les autres délais réglables (avis, annulation, « Prolonger »).
- **Portée** : migration additive `2026_12_15_120000_add_partner_invitation_days_to_settings` (à passer en production) ; `Setting`, `SettingResource`, lang settings ; servi, aucune version de l'app.
- **Corollaires** : `PartnerInvitationTest::test_the_invitation_lasts_the_days_set_in_the_back_office`.
- **Tranché par** : humain, 2026-12-06
