# `2026-12-14` — Un brouillon peut avoir sa place dans un pack

- **Type** : décision
- **Question posée** : « vu que maintenant ce sont des packs est-ce qu'on a encore besoin que l'offre soit publiée pour
  la mettre dans un pack ? » ; proposé : séparer la publication (ce que l'annonceur veut montrer) de la place dans un pack
  (une place payée pour être affiché).
- **Réponse de l'humain** : « oui pars sur cette version ».
- **Ce qui est retenu** :
  - Une offre publiée **ou en brouillon** peut entrer dans un pack (« Ajouter des offres », « Choisir un abonnement ») ;
    une offre archivée, non. Elle n'est affichée que publiée et dans les dates de son pack.
  - Repassée en brouillon, elle **garde** sa place et ses dates ; republiée, elle est de nouveau affichée sans rien
    refaire.
  - Elle quitte son pack seulement archivée, supprimée, retirée à la main, ou passée à un autre compte ou un autre pays.
  - Sur la page d'un pack, la carte d'une offre non publiée porte la pastille de son statut (« Brouillon », orange).
  - Inchangé : le pack gratuit d'office ne se prend qu'à la première publication (décision
    2026-12-13-abonnement-gratuit-d-office).
  - Mise en œuvre : `Packable::canHoldPackPlace()` (Offer : pas archivée), lue par `HasSubscriptionPack`,
    `SubscriptionService::packsFor` et `candidatesFor`.
- **Motif** : un logement loué qu'on dépublie quelques semaines perdait sa place et ses jours, et devait être remis dans
  le pack à la main ; l'annonceur peut aussi préparer une offre et lui réserver une place avant de la publier.
- **Portée** : les cibles en packs (offres). Les partenaires ne sont pas concernés.
- **Corollaires** : une place peut être occupée par une offre invisible (« 3/5 offres » compte les brouillons) : c'est le
  choix de l'annonceur, la pastille le lui montre. Remplace, sur ce seul point, la ligne « Libérer une place » du contrat
  2026-12-14-abonnements-packs, la sortie « dépubliée » de 2026-12-14-packs-choix-de-mise-en-oeuvre et « ses offres
  publiées » de 2026-12-14-mes-packs ; l'écart « dépublier perd les jours restants » tombe.
