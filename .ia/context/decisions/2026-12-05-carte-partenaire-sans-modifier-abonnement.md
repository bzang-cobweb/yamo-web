Remplace en partie : 2026-11-27-partenaire-modifier-admin.md (« Modifier » sur la carte), 2026-12-04-page-abonnement.md (« Abonnement » sur la carte d'un partenaire)

# `2026-12-05` — Cartes de « Mes partenaires » : plus de « Modifier » ni d'« Abonnement »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « enlever le lien modifier dans cards (enlever la partie
  serveur si pas utilisée ailleurs) ; enlever le lien abonnement dans cards (est-ce une bonne idée ?) » ; avis : oui
  pour les partenaires, leur page a « Informations » et « Abonnement » ; garder « Abonnement » sur les offres, qui n'ont
  pas de page.
- **Ce qui est retenu** :
  - la carte d'un partenaire ne sert plus « Modifier » (`edit`) ni « Abonnement » ; son menu garde « Voir » et
    « Prolonger » ; « Informations » et « Abonnement » sont sur la page du partenaire ;
  - `ExtendAction::apply()` gagne `withSubscription` (vrai par défaut) : les cartes de « Mes offres » gardent
    « Abonnement » ;
  - côté serveur, rien d'autre n'est retiré : `PartnerForm` sert « Ajouter » et les étapes d'« Informations », la route
    de modification sert ces étapes ; la modification du formulaire entier d'un coup reste, la version de l'app déjà
    publiée l'appelant depuis la carte.
- **Corollaires** : retirer la modification du formulaire entier (sans étape) une fois la nouvelle version de l'app
  publiée.
- **Portée** : `MyPartnerListing`, `ExtendAction`, tests ; aucun changement de l'app.
- **Tranché par** : humain
