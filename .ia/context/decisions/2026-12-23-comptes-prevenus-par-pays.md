# `2026-12-23` — Les comptes de l'équipe prévenus se choisissent par pays

- **Type** : décision
- **Remplace en partie** : `2026-11-24-partenaire-compte-prevenu.md` et `2026-12-04-compte-des-abonnements.md` (un seul compte pour
  tous les pays).
- **Demande de l'humain** : « les comptes choisis dans les réglages doivent se faire par pays » (chat du 2026-12-23).
- **Ce qui est retenu** : page Application, onglets « Abonnements » et « Partenaires », une liste « Comptes par pays » (un pays actif,
  une seule fois, et son compte). Le compte existant devient celui par défaut : il sert aux pays sans ligne, ou dont le compte est
  supprimé.
- **Le pays d'un fil** : celui du partenaire ; celui du pack ; pour un signalement ou une mesure, celui de l'annonce en cause
  (même supprimée), sinon celui du membre signalé ou visé, à défaut celui de son téléphone, sinon le compte par défaut.
- **Motif** : chaque pays a son équipe et ses moyens de paiement, comme les instructions (`2026-12-04-instructions-par-pays.md`).
- **Portée** : `settings.country_subscription_notify_users` et `country_partner_notify_users` (json, migration additive),
  `Setting::subscriptionNotifyUser`, `partnerNotifyUser`, `SubscriptionService::team`, `MemberReport::team`, `SettingResource`.
  Rien dans l'app.
- **Corollaires** : un fil déjà ouvert passe au nouveau compte à son prochain message ; l'ancien compte garde ce fil dans ses
  Messages, sans plus être averti.
- **Tranché par** : l'humain (par pays) ; le compte par défaut et le pays des signalements par Claude.
