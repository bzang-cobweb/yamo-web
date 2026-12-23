# `2026-12-23` — Pack gratuit, sur sa page et dans « Mes packs » : « Gratuit · 6 mois »

- **Type** : décision
- **Complète** : `2026-12-16-page-pack-paiement-gratuit-sans-lien.md` (la ligne disait « Gratuit » seul).
- **Question posée** : « ajouter le bloc paiement avec comme 2eme ligne gratuit x mois sur les packs sans lien quand l'abonnement est
  gratuit comme c'est deja le cas pour les payants » (humain, chat du 2026-12-23) ;
  puis « dans mes packs ajouter x mois sur celui qui est gratuit » (même jour).
- **Ce qui est retenu** : « Paiement » d'un pack d'annonces gratuit dit « Gratuit · 6 mois », sans lien. Une prolongation payante
  demandée ensuite s'ouvre dans son panneau. Sa carte dans « Mes packs » dit la même chose.
- **Motif** : la durée offerte se lit comme le prix d'un pack payant.
- **Portée** : `SubscriptionPack::priceLabel`, `PackSpaceMenu`, `MyPackListing` ; test `MyPacksTest`. Partenaires et mises en avant disaient déjà « 6 mois · Gratuit », sans lien.
- **Corollaires** : un pack sans aucun achat enregistré n'a pas de ligne « Paiement » : ni son prix ni sa durée ne sont connus.
- **Tranché par** : humain.
