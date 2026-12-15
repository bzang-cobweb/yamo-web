# `2026-12-14` — Supprimer un pack qui n'est pas en cours

- **Type** : décision
- **Question posée** : « pouvoir supprimer un pack ? » ; proposé : seulement les packs non payés (paiement en attente,
  refusé), ou aussi les terminés.
- **Réponse de l'humain** : « Aussi les terminés ».
- **Ce qui est retenu** :
  - Se supprime : un pack qui n'est pas en cours (paiement en attente, refusé, terminé), par son détenteur seul ; un
    pack en cours, non (ses offres sont payées pour être affichées).
  - Dans le menu ⋮ de sa page (« Supprimer », en rouge), après confirmation ; plus sur sa carte de « Mes packs »
    (« cards mes packs enlever la suppression », 2026-12-15) ; `DELETE /api/v1/subscription-packs/{pack}`, gardée par `can:delete,pack`.
  - Ses offres en sortent ; ses abonnements (demande, paiements) et sa conversation avec l'équipe sont supprimés,
    définitivement (`SubscriptionService::deletePack`, le pack verrouillé).
- **Motif** : demande de l'humain.
- **Portée** : les packs d'offres.
- **Corollaires** : l'historique de paiement d'un pack supprimé est perdu, y compris pour l'équipe au back-office ; une
  validation en cours sur un pack supprimé ne trouve plus rien.
