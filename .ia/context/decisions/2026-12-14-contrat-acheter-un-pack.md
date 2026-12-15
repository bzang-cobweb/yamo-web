# `2026-12-14` — Contrat « Acheter un pack », validé ; abonnements d'offres supprimés

- **Type** : décision
- **Question posée** : contrat `specs/2026-12-14-acheter-un-pack.md` (le pack est ce qui s'achète, se paie, se prolonge
  et dont on parle avec l'équipe ; depuis une offre, on choisit seulement un pack) et ses trois points à trancher.
- **Réponse de l'humain** : « Je valide » ; puis « faire un truncate des abonnements issus d'une offre » et, après le
  décompte, « Oui, tout supprimer ».
- **Ce qui est retenu** :
  - Les défauts des points à trancher : plus d'achat depuis une offre ; pas d'offre dans un pack avant sa validation ;
    un pack démarre le jour de sa validation.
  - Base locale : 5 abonnements pris depuis une offre, 4 conversations d'abonnement d'offres et les 2 packs supprimés ;
    l'offre qui était dans un pack en est sortie (dates effacées). Les 5 abonnements de partenaires sont gardés.
  - L'ancien parcours (un abonnement pris pour une offre, qui ouvre un pack) n'est plus géré : tout abonnement d'offres
    est pris pour un pack ; la conversation d'abonnement est celle du pack (`topic` `subscription`, `subject_type` la
    classe `SubscriptionPack`, `subject_id` l'identifiant du pack).
- **Motif** : c'est le pack qu'on achète ; l'app n'est pas déployée, aucune donnée réelle à reprendre.
- **Portée** : les offres. Les partenaires ne changent pas.
- **Corollaires** : remplace, pour les offres, la reprise des abonnements existants en packs de 1 du contrat
  2026-12-14-abonnements-packs.
