# `2026-12-15` — Un nom pour chaque pack

- **Type** : décision
- **Question posée** : —
- **Réponse de l'humain** : « l'utilisateur doit pouvoir donner un nom à ses packs (max 50 caractères) ».
- **Ce qui est retenu** :
  - Colonne `subscription_packs.name` (50 caractères, facultative ; migration additive
    `2026_12_24_100500_add_name_to_subscription_packs`).
  - « Renommer le pack » dans le menu ⋮ de sa liste d'offres : un champ « Nom » (« formulaire renommer label Nom »), obligatoire (« et
    obligatoire »), 50 caractères au plus, « Pack 10 offres » en indication. `PUT /api/v1/subscription-packs/{pack}`,
    son détenteur seul.
  - À l'achat (« Prendre ce pack », `PackBuyForm`) : le champ « Nom », obligatoire, 50 caractères au plus
    (« Dans le formulaire prendre un pack ajouter le champ nom obligatoire ») ; le pack gratuit pris d'office n'en a pas
    (« Pack 10 offres ») et se renomme ensuite.
  - Son nom (sinon « Pack 10 offres ») : titre de sa carte dans « Mes packs », titre de sa page, en-tête de sa
    conversation (`SubscriptionPack::displayLabel`). Les messages à l'équipe et le back-office gardent « Pack 10 offres ».
- **Motif** : demande de l'humain ; distinguer ses packs.
- **Portée** : les packs d'offres.
- **Corollaires** : aucun changement de l'app.
