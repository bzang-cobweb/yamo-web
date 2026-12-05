# Retex — « Mes offres » comme « Mes partenaires »

- Règle domiciliée : le lien « Abonnement » d'une page de gestion vit dans `ExtendAction::pageTarget()`, partagé par les
  pages d'offre et de partenaire (il était recopié dans `PartnerSpaceMenu`).
- Les deux pages (`PartnerSpaceMenu`, `OfferSpaceMenu`) ont chacune leurs petites fonctions `entry()` / `row()` : deux
  copies, règle candidate si une troisième page arrive (une aide commune pour les lignes d'un sous-menu servi).
- Rien ne s'est produit deux fois.
