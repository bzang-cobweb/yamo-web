# `2026-12-17` — Page « Abonnement » d'un partenaire qui a déjà un abonnement

- **Type** : décision
- **Question posée** : « quand un abonnement existe la page abonnement ouvre une page avec le détail de l'abonnement et
  son statut » ; contenu présenté, réponse : « Oui, comme ça » (humain, chat du 2026-12-17).
- **Décision** : pour ses administrateurs, dès qu'un partenaire a un abonnement (tout statut), le lien « Abonnement » de
  sa page ouvre une page (pas un panneau) « Abonnement », le nom du partenaire dessous. Elle montre l'abonnement en
  attente de paiement s'il y en a un, sinon le dernier validé, sinon le dernier :
  - sa pastille de statut (« Paiement en attente », « Validé », « Refusé ») ;
  - « Abonnement » (formule et prix), « Période » (validé : celle de son pack), « Référence », « Paiement » (en
    attente : les indications du pays), le motif (refusé) ;
  - « Messages », son fil d'abonnement, ses non-lus en deuxième ligne ;
  - en bas, « Prolonger l'abonnement » quand c'est possible (le formulaire des formules en panneau).
  Sans abonnement encore : inchangé, le lien ouvre les formules ; les autres comptes : une ligne à lire.
- **Remplace** : pour un partenaire déjà abonné, le fil d'abonnement ou les formules au lien « Abonnement ».
- **Mécanisme** : `PartnerSpaceMenu`, sous-page `partner.{id}.subscription`. Serveur seulement.
- **Portée** : serveur seulement ; test `SubscriptionTest`.
- **Tranché par** : humain.
