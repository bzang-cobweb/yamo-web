# `2026-12-14` — « Tarifs » des partenaires dans « Espace partenaire »

- **Type** : décision
- **Question posée** : « mettre le liens abonnements des partenaires dans espace partenaire » ; les formules des
  partenaires (« Tarifs ») s'ouvraient du menu ⋮ de « Mes partenaires » : les déplacer, les ajouter, ou un lien
  « Abonnements » ?
- **Réponse de l'humain** : « Déplacer « Tarifs » ».
- **Ce qui est retenu** : un lien « Tarifs » (liste `subscription.pricing.partner`) dans le groupe « Espace
  partenaire » du profil, juste sous « Mes partenaires », pour tous les comptes ; le menu ⋮ de « Mes partenaires »
  n'a plus que « Ajouter » (rien pour qui ne peut pas créer). Les offres ne changent pas.
- **Motif** : les abonnements des partenaires se trouvent avec le reste de l'espace partenaire.
- **Portée** : `PartnerServiceProvider` (lien du profil), `MyPartnerListing::headerActionsFor`.
- **Corollaires** : remplace, pour les partenaires, l'entrée « Tarifs » du menu ⋮ (décision
  2026-12-04-menu-abonnements) ; s'ouvre en page, plus en panneau.
- **Tranché par** : l'humain
