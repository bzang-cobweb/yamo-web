# `2026-12-17` — Page d'un partenaire : les pastilles de l'en-tête comme sa carte

- **Type** : décision
- **Question posée** : « garder uniquement la pastille paiement en attente sur l'entête et annuler la dernière demande »,
  puis « ou alors enlever validé et toujours garder les 2 autres comme sur les cards où on affiche en validation
  seulement et jamais validé » (humain, chat du 2026-12-17) ; la demande précédente (les pastilles d'abonnement sur le
  lien « Abonnement ») est annulée avant tout commit : ni l'app ni le serveur ne la gardent.
- **Décision** : l'en-tête de la page d'un partenaire porte les mêmes pastilles que sa carte de « Mes partenaires » :
  pas encore validé, sa validation seule (« En validation », « Refusé ») ; validé, jamais « Validé », mais son affichage
  (« Affiché jusqu'au … », « Expiré le … »), puis « Paiement en attente » quand un abonnement attend son paiement.
- **Remplace** : « Validé » dans l'en-tête (décision 2026-12-16-page-partenaire-pastilles).
- **Mécanisme** : `PartnerSpaceMenu::page()` (`header.tags`), la même règle que `MyPartnerListing::item()`.
- **Portée** : serveur seulement ; tests `PartnerSpaceApiTest`, `SubscriptionTest`.
- **Tranché par** : humain.
