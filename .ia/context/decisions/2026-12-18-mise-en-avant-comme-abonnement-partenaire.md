# `2026-12-18` — Mise en avant : une annonce, son pack à elle, comme l'abonnement d'un partenaire

- **Type** : décision
- **Question posée** : l'humain, dans le chat : « pour ces 2 nouveaux packs c'est toujours pour une seule annonce donc
  faire plutôt comme les abonnements partenaire ».
- **Remplace en partie** : 2026-12-18-contrat-mise-en-avant-par-packs (le défaut « places réglées par formule », l'achat
  depuis des « Tarifs », les packs de mise en avant dans « Mes packs » et le choix d'un pack existant depuis l'annonce).
- **Ce qui est retenu** :
  - Un pack `offer_featured` ou `offer_boosted` est celui d'une annonce, d'une place : créé à son premier choix de
    formule, puis prolongé (comme le pack d'un partenaire, décision 2026-12-16-pack-partenaire). Sans nom.
  - Sur la page de l'annonce publiée, la ligne « À la une » / « En vedette dans la région » : « Mettre à la une » ouvre
    ses formules dans un panneau (durée et prix, « Choisir cette formule »), puis la confirmation : référence, statut,
    comment payer ; un achat à payer, la ligne ouvre son panneau « Paiement » ; en cours, « À la une jusqu'au … » et la
    ligne propose de prolonger. Sans formule proposée et sans pack : pas de ligne.
  - Plus de « Tarifs » de mise en avant, plus de « Prendre un pack » ni de « Choisir un pack » de mise en avant ; ces
    packs ne sont pas dans « Mes packs ».
  - Au back-office, les formules de ces deux types n'ont pas de nombre d'annonces (toujours 1).
  - Repassée en brouillon, l'annonce garde son pack de mise en avant (elle n'est montrée que publiée) ; archivée ou
    supprimée, elle le quitte.
- **Portée** : web (`SubscriptionService::promotionPlansFor`, `requestPromotion`, `SubscriptionExtendForm`,
  `SubscriptionConfirmationForm`, `ExtendAction`, `OfferController::promote`, `OfferSpaceMenu`, `SubscriptionForm` du
  back-office, traductions, seeder, tests). App : aucun changement.
- **Tranché par** : humain (le principe) ; session (le détail, calqué sur le partenaire)
